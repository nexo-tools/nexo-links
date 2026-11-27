<?php

// Nexo Links in transition (NEXO_AUTH_MODE=transition until
// NEXO_AUTH_TRANSITION_UNTIL, CONTRATO-F3 §2.7 + §0.1 item 1). This instance has
// real password accounts whose pages are published and shared (a printed QR, a
// short link): none of those people may lose their page on the way to Nexo ID.
// The template's own suite (tests/Feature/NexoSso) proves the mechanism on
// throwaway routes; this file walks the same recorridos on THIS tool's real
// routes — the login, the dashboard banner, the reset — and checks the one thing
// only this tool can: the public page is still there, byte for byte, after the
// account is joined, by either path.

use App\Mail\NexoIdLinked;
use App\Models\Link;
use App\Models\Page;
use App\Models\User;
use App\Notifications\ResetPasswordQueued;
use App\Services\NexoSso\NexoSsoFlows;
use App\Services\NexoSso\NexoSsoUserResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Foundation\Vite;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;

require_once __DIR__.'/NexoSso/NexoSsoTestSupport.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    // The SSO routes are registered at boot from NEXO_SSO_ENABLED (phpunit.xml
    // turns it on); a standalone run has none of them, so nothing to walk.
    if (! Route::has('nexo-sso.callback')) {
        $this->markTestSkipped('Standalone run (NEXO_SSO_ENABLED=false at boot): no Nexo ID routes.');
    }

    config([
        'nexo-sso.enabled' => true,
        'nexo-sso.issuer' => 'https://nexoid.test',
        'nexo-sso.client_id' => '11111111-2222-3333-4444-555555555555',
        'nexo-sso.auth_mode' => 'transition',
        'nexo-sso.transition_until' => '2027-01-31',
    ]);
    $this->travelTo(now()->setDate(2026, 12, 1)->setTime(12, 0));
    transitionProvider();
});

/** A real-looking local account: a password, and a published page with a link. */
function transitionAccount(string $email = 'laherreria@example.com', string $handle = 'laherreria'): User
{
    $user = User::factory()->create(['email' => $email, 'password' => Hash::make('secret-password')]);
    $page = Page::factory()->for($user)->create(['username' => $handle, 'bio' => 'Herrería artesanal']);
    Link::factory()->create(['page_id' => $page->id, 'title' => 'Reservas', 'url' => 'https://example.com/reservas']);

    return $user;
}

/** What a visitor gets at /{handle}, from a fresh render (no cached copy). */
function transitionPublicHtml(TestCase $test, string $handle = 'laherreria'): string
{
    cache()->flush();
    auth()->guard('web')->logout();
    // A fresh Vite per render: it prints the font preloads once per instance,
    // and the test reuses one application for every request.
    app()->forgetInstance(Vite::class);
    Facade::clearResolvedInstance(Vite::class);

    $html = (string) $test->get('/'.$handle.'?lang=es')->assertOk()->getContent();
    cache()->flush();

    return $html;
}

/**
 * A fake Nexo ID whose token endpoint answers with whatever identity the test
 * set last (transitionAnswerAs): one fake for the whole test, because a second
 * Http::fake() would only queue behind the first.
 */
function transitionProvider(): void
{
    $issuer = config('nexo-sso.issuer');
    $GLOBALS['transitionIdToken'] = nexoSsoIdToken();

    Http::fake([
        $issuer.'/.well-known/openid-configuration' => Http::response([
            'issuer' => $issuer,
            'authorization_endpoint' => $issuer.'/oauth/authorize',
            'token_endpoint' => $issuer.'/oauth/token',
            'jwks_uri' => $issuer.'/oauth/jwks',
            'end_session_endpoint' => $issuer.'/oauth/logout',
        ]),
        $issuer.'/oauth/jwks' => Http::response(['keys' => [nexoSsoKeypair()['jwk']]]),
        $issuer.'/oauth/token' => fn () => Http::response(['access_token' => 'fake', 'token_type' => 'Bearer', 'id_token' => $GLOBALS['transitionIdToken']]),
    ]);
}

/** Nexo ID answers the next code exchange with these claims (and the nonce of $authorize, if given). */
function transitionAnswerAs(array $claims, ?TestResponse $authorize = null): void
{
    $nonce = $authorize !== null ? (nexoSsoAuthorizeQuery($authorize)['nonce'] ?? nexoSsoNonce()) : nexoSsoNonce();
    $GLOBALS['transitionIdToken'] = nexoSsoIdToken(array_merge(['nonce' => $nonce], $claims));
}

/** The provider's redirect back to the callback for the flow $authorize started. */
function transitionCallback(TestCase $test, TestResponse $authorize): TestResponse
{
    return $test->get(route('nexo-sso.callback', ['code' => 'auth-code', 'state' => nexoSsoAuthorizeQuery($authorize)['state']]));
}

test('the login puts Nexo ID first, folds the password form with the cut-over date and offers no «Recordarme»', function (): void {
    $html = (string) $this->get('/login?lang=es')->assertOk()->getContent();

    expect(strpos($html, route('nexo-sso.redirect')))->toBeLessThan(strpos($html, 'name="password"'))
        ->and($html)->toContain('<details')
        ->toContain('Usar email y contraseña')
        ->toContain('31 de enero de 2027')
        ->not->toContain('name="remember"');
});

test('an account already linked to Nexo ID is told it signs in there, and stays out', function (): void {
    $user = transitionAccount();
    $user->forceFill(['nexo_id_sub' => 'linked-sub'])->save();

    $this->post('/login?lang=es', ['email' => $user->email, 'password' => 'secret-password'])
        ->assertSessionHasErrors(['email' => 'Esta cuenta ya entra con Nexo ID.']);
    $this->assertGuest();
});

test('an unlinked account signs in with its password, never remembered, and the panel offers «Unir mi cuenta»', function (): void {
    $user = transitionAccount();

    $response = $this->post('/login', ['email' => $user->email, 'password' => 'secret-password', 'remember' => 'on']);

    $response->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($user);
    expect(collect($response->headers->getCookies())->filter(fn ($cookie) => str_starts_with($cookie->getName(), 'remember_'))->all())->toBe([]);

    $this->get('/dashboard?lang=es')->assertOk()
        ->assertSee('data-nexo-sso-transition-banner', false)
        ->assertSee('Desde el 1 de febrero de 2027 se entra solo con Nexo ID.')
        ->assertSee('Puedes unir esta cuenta a un Nexo ID con otro email.')
        ->assertSee('action="'.route('nexo-sso.link').'"', false)
        ->assertSee('Unir mi cuenta');
});

test('«Unir mi cuenta» with ANOTHER email: confirmed, the account joins Nexo ID and its page stays public and the same', function (): void {
    Mail::fake();
    $user = transitionAccount();
    $before = transitionPublicHtml($this);

    $this->actingAs($user);
    $authorize = $this->post(route('nexo-sso.link'), ['to' => '/dashboard']);
    expect((string) $authorize->headers->get('Location'))->toStartWith('https://nexoid.test/oauth/authorize?');

    transitionAnswerAs(['sub' => 'nexo-sub-1', 'sid' => 'sid-1', 'email' => 'alvaro@nexo.example', 'email_verified' => true, 'name' => 'Alvaro'], $authorize);

    // Another email: nothing joined until the person confirms, seeing both.
    transitionCallback($this, $authorize)->assertRedirect(route('nexo-sso.link.confirm'));
    expect($user->fresh()->nexo_id_sub)->toBeNull();
    $this->get(route('nexo-sso.link.confirm'))->assertOk()
        ->assertSee('laherreria@example.com')
        ->assertSee('alvaro@nexo.example');

    $this->post(route('nexo-sso.link.confirm.store'), ['choice' => 'link'])->assertRedirect('/dashboard');

    expect($user->fresh()->nexo_id_sub)->toBe('nexo-sub-1')
        ->and(session('nexo_sso.sub'))->toBe('nexo-sub-1');
    $this->assertAuthenticatedAs($user);

    // The owner hears about it at the address the account had.
    Mail::assertQueued(NexoIdLinked::class, fn (NexoIdLinked $mail): bool => $mail->hasTo('laherreria@example.com')
        && $mail->how === NexoSsoUserResolver::EXPLICIT);

    // The page: same handle, same links, same HTML for a visitor.
    expect(transitionPublicHtml($this))->toBe($before);

    // The next sign-in with that Nexo ID lands on the same account (by sub)
    // and brings the name and email from Nexo ID — the page still the same.
    $this->post('/auth/nexo/logout');
    auth()->guard('web')->logout();
    $this->flushSession();
    transitionAnswerAs(['sub' => 'nexo-sub-1', 'email' => 'alvaro@nexo.example', 'email_verified' => true, 'name' => 'Alvaro']);
    nexoSsoCallback($this)->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->email)->toBe('alvaro@nexo.example')
        ->and(User::query()->count())->toBe(1)
        ->and(Page::query()->count())->toBe(1);
    expect(transitionPublicHtml($this))->toBe($before);
});

test('«Unir mi cuenta» refuses a Nexo ID already joined to another account, and the password session goes on', function (): void {
    $user = transitionAccount();
    $other = transitionAccount('otra@example.com', 'otra');
    $other->forceFill(['nexo_id_sub' => 'nexo-sub-1'])->save();

    $this->actingAs($user);
    $authorize = $this->post(route('nexo-sso.link'), ['to' => '/dashboard']);
    transitionAnswerAs(['sub' => 'nexo-sub-1', 'email' => 'alvaro@nexo.example', 'email_verified' => true], $authorize);

    transitionCallback($this, $authorize)->assertRedirect('/dashboard');

    expect($user->fresh()->nexo_id_sub)->toBeNull();
    $this->assertAuthenticatedAs($user);
    // The banner says why, once (in the language of the callback that refused it).
    $this->get('/dashboard')->assertOk()
        ->assertSee('data-nexo-sso-link-error', false)
        ->assertSee(__('That Nexo ID account is already linked to another :app account.', ['app' => config('app.name')]));
});

test('«Primera vez» → «Ya tengo una cuenta con otro email» → the password → confirmed: joined, page public and the same', function (): void {
    Mail::fake();
    $user = transitionAccount();
    $before = transitionPublicHtml($this);

    // Nexo ID with an email no account here uses.
    transitionAnswerAs(['sub' => 'nexo-sub-2', 'sid' => 'sid-2', 'email' => 'alvaro@nexo.example', 'email_verified' => true, 'name' => 'Alvaro']);
    nexoSsoCallback($this, mode: NexoSsoFlows::INTERACTIVE, return: '/dashboard')->assertRedirect(route('nexo-sso.new-account'));

    $this->get(route('nexo-sso.new-account').'?lang=es')->assertOk()
        ->assertSee('¿Primera vez en '.config('app.name').'?')
        ->assertSee('Ya tengo una cuenta con otro email');
    expect(User::query()->count())->toBe(1);

    $this->post(route('nexo-sso.new-account.store'), ['choice' => 'existing'])->assertRedirect(route('login'));
    $this->get('/login')->assertOk()->assertSee('data-nexo-sso-link-notice', false);

    // This tool's own password login (LoginRequest → redirect()->intended).
    $this->post('/login', ['email' => 'laherreria@example.com', 'password' => 'secret-password'])
        ->assertRedirect(route('nexo-sso.link.confirm'));
    expect($user->fresh()->nexo_id_sub)->toBeNull();
    $this->get(route('nexo-sso.link.confirm').'?lang=es')->assertOk()
        ->assertSee('¿Unir esta cuenta a Nexo ID?')
        ->assertSee('laherreria@example.com')
        ->assertSee('alvaro@nexo.example');

    $this->post(route('nexo-sso.link.confirm.store'), ['choice' => 'link'])->assertRedirect();

    expect($user->fresh()->nexo_id_sub)->toBe('nexo-sub-2')
        ->and(User::query()->count())->toBe(1)
        ->and(Page::query()->count())->toBe(1);
    $this->assertAuthenticatedAs($user);
    Mail::assertQueued(NexoIdLinked::class, fn (NexoIdLinked $mail): bool => $mail->hasTo('laherreria@example.com'));

    expect(transitionPublicHtml($this))->toBe($before);
});

test('«Crear mi cuenta» creates the account with its own unpublished page and opens the dashboard', function (): void {
    $existing = transitionAccount();

    transitionAnswerAs(['sub' => 'nexo-sub-3', 'email' => 'nueva@nexo.example', 'email_verified' => true, 'name' => 'La Herrería']);
    nexoSsoCallback($this, mode: NexoSsoFlows::INTERACTIVE, return: '/dashboard')->assertRedirect(route('nexo-sso.new-account'));

    $this->post(route('nexo-sso.new-account.store'), ['choice' => 'create'])->assertRedirect('/dashboard');

    $created = User::query()->where('nexo_id_sub', 'nexo-sub-3')->firstOrFail();
    $this->assertAuthenticatedAs($created);
    expect($created->page)->not->toBeNull()
        ->and($created->page->username)->not->toBe('laherreria') // the taken handle is never handed out again
        ->and($created->page->isPublished())->toBeFalse()
        ->and($existing->fresh()->nexo_id_sub)->toBeNull();

    $this->get('/dashboard')->assertOk();
});

test('the password reset is only for accounts not linked yet, with the same answer for both', function (): void {
    Notification::fake();
    $linked = transitionAccount();
    $linked->forceFill(['nexo_id_sub' => 'linked-sub'])->save();
    $unlinked = transitionAccount('otra@example.com', 'otra');

    $this->post('/forgot-password', ['email' => $linked->email])->assertSessionHas('status', __(Password::RESET_LINK_SENT));
    $this->post('/forgot-password', ['email' => $unlinked->email])->assertSessionHas('status', __(Password::RESET_LINK_SENT));

    Notification::assertNothingSentTo($linked);
    Notification::assertSentTo($unlinked, ResetPasswordQueued::class);
});

test('a reset link mailed before the account was linked no longer brings the password back', function (): void {
    $user = transitionAccount();
    $token = Password::createToken($user);
    $user->forceFill(['nexo_id_sub' => 'linked-sub'])->save();

    $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'another-password-1', 'password_confirmation' => 'another-password-1'])
        ->assertSessionHasErrors('email');

    expect(Hash::check('secret-password', $user->fresh()->password))->toBeTrue();
});

test('the local sign-up is closed: the GET goes to Nexo ID\'s sign-up through this tool and the POST is gone', function (): void {
    // An old «Crear cuenta» bookmark comes back to Links too (sso-client v2.2).
    $this->get('/register')->assertRedirect(route('nexo-sso.enter', ['to' => '/dashboard', 'signup' => 1]));
    $this->post('/register', ['name' => 'X', 'username' => 'xyz', 'email' => 'x@example.com', 'password' => 'secret-password-1', 'password_confirmation' => 'secret-password-1'])
        ->assertNotFound();

    expect(User::query()->where('email', 'x@example.com')->exists())->toBeFalse();
});

test('the landing sends «Crea tu página» and «Crear cuenta» to Nexo ID\'s sign-up through this tool, and «Iniciar sesión» to the login', function (): void {
    $html = (string) $this->get('/?lang=es')->assertOk()->getContent();
    $signUp = e(route('nexo-sso.enter', ['to' => '/dashboard', 'signup' => 1]));

    // «Crea tu página» twice (hero and closing), «Crear cuenta» in the phone sheet.
    expect(substr_count($html, 'href="'.$signUp.'"'))->toBeGreaterThanOrEqual(3)
        ->and($html)->toContain('Crea tu página')
        ->toContain('Crear cuenta')
        ->toContain('href="'.route('login').'"')
        ->not->toContain('href="'.url('/register').'"')
        ->not->toContain('nexoid.test/register');
});

test('«Crea tu página» → Nexo ID\'s sign-up → «¿Primera vez?» → «Crear mi cuenta» → the dashboard of a new page', function (): void {
    transitionAccount(); // a real account with another email: never touched

    $html = (string) $this->get('/?lang=es')->assertOk()->getContent();
    preg_match('/<a class="nexo-btn nexo-btn--primary" href="([^"]+)">Crea tu página<\/a>/', $html, $cta);
    expect($cta[1] ?? null)->not->toBeNull('The landing has no «Crea tu página».');

    // The tool asks Nexo ID for its sign-up screen, and for the way back
    // (since nexo-sso-client v2.3 through the page that jumps there, AC-ENTER-7).
    $authorize = $this->get(html_entity_decode($cta[1]))->assertOk();
    expect(nexoSsoAuthorizeUrl($authorize))->toStartWith('https://nexoid.test/oauth/authorize?')
        ->and(nexoSsoAuthorizeQuery($authorize)['prompt'] ?? null)->toBe('create');

    // Nexo ID created the account and verified its email; it matches nobody here.
    transitionAnswerAs(['sub' => 'nexo-sub-new', 'sid' => 'sid-new', 'email' => 'nueva@nexo.example', 'email_verified' => true, 'name' => 'Nueva Tienda'], $authorize);
    transitionCallback($this, $authorize)->assertRedirect(route('nexo-sso.new-account'));
    $this->get(route('nexo-sso.new-account').'?lang=es')->assertOk()
        ->assertSee('¿Primera vez en Nexo Links?')
        ->assertSee('Crear mi cuenta');

    $this->post(route('nexo-sso.new-account.store'), ['choice' => 'create'])->assertRedirect('/dashboard');

    $created = User::query()->where('nexo_id_sub', 'nexo-sub-new')->firstOrFail();
    $this->assertAuthenticatedAs($created);
    expect($created->page)->not->toBeNull()
        ->and($created->page->isPublished())->toBeFalse()
        ->and(User::query()->count())->toBe(2);
    $this->get('/dashboard?lang=es')->assertOk();
});

test('the login opens the password fold only for whoever chose «Ya tengo una cuenta con otro email»', function (): void {
    $fold = function (string $html): string {
        preg_match('/<details[^>]*data-nexo-password-fold[^>]*>/', $html, $tag);

        return $tag[0] ?? '';
    };

    // A plain visit: folded, Nexo ID first.
    expect($fold((string) $this->get('/login')->assertOk()->getContent()))->not->toBe('')->not->toMatch('/\sopen\b/');

    // Back from «¿Primera vez?» → «Ya tengo una cuenta con otro email».
    transitionAnswerAs(['sub' => 'nexo-sub-4', 'email' => 'alvaro@nexo.example', 'email_verified' => true]);
    nexoSsoCallback($this, mode: NexoSsoFlows::INTERACTIVE, return: '/dashboard')->assertRedirect(route('nexo-sso.new-account'));

    // Landing on «¿Primera vez?» without choosing opens nothing yet.
    expect($fold((string) $this->get('/login')->assertOk()->getContent()))->not->toMatch('/\sopen\b/');

    $this->post(route('nexo-sso.new-account.store'), ['choice' => 'existing'])->assertRedirect(route('login'));
    $html = (string) $this->get('/login?lang=es')->assertOk()->getContent();
    expect($fold($html))->toMatch('/\sopen\b/')
        ->and($html)->toMatch('/<input[^>]*id="email"[^>]*autofocus/')
        ->toContain('data-nexo-sso-link-notice');

    // Its 15 minutes over, the login is folded again.
    $this->travel(16)->minutes();
    expect($fold((string) $this->get('/login')->assertOk()->getContent()))->not->toMatch('/\sopen\b/');
});

test('the day after NEXO_AUTH_TRANSITION_UNTIL it behaves as sso', function (): void {
    $user = transitionAccount();
    $this->travelTo(now()->setDate(2027, 2, 1)->setTime(0, 0, 1));

    $this->post('/login', ['email' => $user->email, 'password' => 'secret-password'])->assertNotFound();
    $this->assertGuest();
    $this->get('/register')->assertNotFound();
    $this->get('/forgot-password')->assertNotFound();
    $this->get('/dashboard')->assertRedirect(route('nexo-sso.enter', ['to' => '/dashboard']));
    expect((string) $this->get('/login')->assertOk()->getContent())->not->toContain('name="password"');

    // A password session left open from before the cut-over is closed.
    $this->actingAs($user)->get('/dashboard')->assertRedirect(route('nexo-sso.enter', ['to' => '/dashboard']));
    $this->assertGuest();

    // And the page is still out there for its visitors.
    $this->get('/laherreria')->assertOk()->assertSee('Reservas');
});

test('the last day of the transition still lets an unlinked account in with its password', function (): void {
    $user = transitionAccount();
    $this->travelTo(now()->setDate(2027, 1, 31)->setTime(23, 59));

    $this->post('/login', ['email' => $user->email, 'password' => 'secret-password'])->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($user);
});
