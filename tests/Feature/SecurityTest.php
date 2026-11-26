<?php

use App\Models\Link;
use App\Models\Page;

test('security headers are sent on public pages', function () {
    $page = Page::factory()->create();

    $response = $this->get('/'.$page->username);

    $response->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

    expect($response->headers->get('Content-Security-Policy'))
        ->toContain("default-src 'self'")
        ->toContain("frame-ancestors 'none'")
        ->toContain("object-src 'none'");
});

test('upgrade-insecure-requests only over https, so a local http instance loads in WebKit', function () {
    $page = Page::factory()->create();

    // nexo-ui v2.1 (CONTRATO-F3 §0.1 item 8): on plain http WebKit upgrades every
    // same-origin asset and form to https://, which nothing answers there.
    expect($this->get('http://localhost/'.$page->username)->headers->get('Content-Security-Policy'))
        ->not->toContain('upgrade-insecure-requests');
    expect($this->get('https://localhost/'.$page->username)->headers->get('Content-Security-Policy'))
        ->toContain('upgrade-insecure-requests');
});

test('the htaccess CSP stays in sync with the middleware', function () {
    $page = Page::factory()->create();

    // The policy production serves: HTTPS, SSO on against the production Nexo
    // ID, and the default hub (config/nexo.php) for the beacon.
    config([
        'nexo-sso.enabled' => true,
        'nexo-sso.issuer' => 'https://nexoid.alvarocdev.com',
        'nexo.beacon.endpoint' => 'https://nexotools.alvarocdev.com/beacon',
    ]);

    $middlewarePolicy = $this->get('https://localhost/'.$page->username)
        ->headers->get('Content-Security-Policy');

    $htaccess = file_get_contents(public_path('.htaccess'));
    preg_match('/Content-Security-Policy "([^"]+)"/', $htaccess, $matches);

    expect($matches[1] ?? null)->toBe($middlewarePolicy);
});

test('security headers are sent on the dashboard', function () {
    $page = Page::factory()->create();

    $this->actingAs($page->user)->get('/dashboard')
        ->assertOk()
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeaderMissing('X-Powered-By');
});

test('no page loads external fonts or third-party assets', function () {
    $page = Page::factory()->create();

    foreach (['/', '/help', '/login', '/'.$page->username] as $uri) {
        $content = $this->get($uri)->getContent();

        expect($content)
            ->not->toContain('fonts.bunny.net')
            ->not->toContain('fonts.googleapis.com')
            ->not->toContain('cdn.');
    }
});

test('registration is rate limited', function () {
    for ($i = 0; $i < 10; $i++) {
        $this->post('/register', []);
    }

    $this->post('/register', [])->assertTooManyRequests();
});

test('password reset requests are rate limited', function () {
    for ($i = 0; $i < 6; $i++) {
        $this->post('/forgot-password', ['email' => 'someone@example.com']);
    }

    $this->post('/forgot-password', ['email' => 'someone@example.com'])->assertTooManyRequests();
});

test('accessibility basics: skip link, form labels and expanded state', function () {
    $page = Page::factory()->create();

    $this->actingAs($page->user)->get('/dashboard')
        ->assertOk()
        ->assertSee('Skip to content')
        ->assertSee('id="main"', false)
        ->assertSee('aria-label="Platform"', false)
        ->assertSee('aria-label="Country code"', false)
        ->assertSee('aria-expanded', false);
});

test('public pages keep focus-visible styles on interactive elements', function () {
    $page = Page::factory()->create();
    Link::factory()->create(['page_id' => $page->id]);

    $this->get('/'.$page->username)
        ->assertOk()
        ->assertSee('focus-visible:ring-2', false);
});

test('standalone (SSO off): form-action stays \'self\' even with an issuer left in the config', function () {
    $page = Page::factory()->create();

    // An instance that switched SSO off but kept NEXO_SSO_ISSUER must not keep
    // letting its forms hand the browser to that origin.
    config(['nexo-sso.enabled' => false, 'nexo-sso.issuer' => 'https://nexoid.alvarocdev.com']);

    expect($this->get('/'.$page->username)->headers->get('Content-Security-Policy'))
        ->toContain("form-action 'self';");
});
