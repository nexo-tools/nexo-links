<?php

// D8 (CONTRATO-F3 §5.4) on the public page /{username}: no tool header, the
// family's public footer (language, theme, «Hecho con Nexo Links») and the
// «Editar» chip ONLY for the owner with a session.
//
// The trap is the page cache: /{username} is rendered once per page and
// language and served to every visitor for up to an hour. If the owner's render
// — with the chip, with anything of their session — ever landed in that cache,
// every visitor would get it. So the owner's render never touches the cache and
// is never kept by the browser, and the shared one is rendered without anything
// of the request that produced it.

use App\Models\Link;
use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function publicChromePage(): Page
{
    $page = Page::factory()->create(['username' => 'laherreria']);
    Link::factory()->create(['page_id' => $page->id, 'title' => 'Reservas']);

    return $page;
}

function publicChromeCached(Page $page, string $locale = 'en'): ?string
{
    $html = cache()->get("page:{$page->id}:{$locale}");

    return is_string($html) ? $html : null;
}

test('a visitor gets the public footer — language, theme, «Made with» — and no tool header nor chip', function (): void {
    $page = publicChromePage();

    $html = (string) $this->get('/laherreria?lang=en')->assertOk()->getContent();

    expect($html)->toContain('data-nexo-public-footer')
        ->toContain('data-nexo-theme-toggle')
        ->toContain('data-nexo-locale-inline')
        ->toContain('Made with Nexo Links')
        ->not->toContain('data-nexo-header')
        ->not->toContain('data-nexo-account-menu')
        ->not->toContain('data-nexo-edit-chip');
});

test('the owner with a session gets «Edit» to the dashboard, from a render that is never cached nor stored', function (): void {
    $page = publicChromePage();

    $response = $this->actingAs($page->user)->get('/laherreria?lang=en')->assertOk();

    expect(preg_match('/<a[^>]*href="'.preg_quote(route('dashboard'), '/').'"[^>]*data-nexo-edit-chip/s', (string) $response->getContent()))->toBe(1);
    expect((string) $response->headers->get('Cache-Control'))->toContain('no-store')->toContain('private');
    expect(publicChromeCached($page))->toBeNull('The owner\'s render went into the cache every visitor shares.');
    expect((string) $response->getContent())->not->toContain('data-nexo-header');
});

test('a visitor right after the owner gets no chip', function (): void {
    $page = publicChromePage();

    $this->actingAs($page->user)->get('/laherreria?lang=en')->assertOk()->assertSee('data-nexo-edit-chip', false);

    auth()->guard('web')->logout();
    $this->flushSession();

    $visitor = (string) $this->get('/laherreria?lang=en')->assertOk()->getContent();
    expect($visitor)->not->toContain('data-nexo-edit-chip')
        ->and(publicChromeCached($page))->not->toBeNull()
        ->and((string) publicChromeCached($page))->not->toContain('data-nexo-edit-chip');
});

test('the owner right after a visitor still gets the chip (the cached copy is not theirs)', function (): void {
    $page = publicChromePage();

    $this->get('/laherreria?lang=en')->assertOk()->assertDontSee('data-nexo-edit-chip', false);
    expect(publicChromeCached($page))->not->toBeNull();

    $this->actingAs($page->user)->get('/laherreria?lang=en')->assertOk()->assertSee('data-nexo-edit-chip', false);
    expect((string) publicChromeCached($page))->not->toContain('data-nexo-edit-chip');
});

test('somebody else with a session is a visitor: no chip, the shared copy', function (): void {
    $page = publicChromePage();
    $other = User::factory()->create();

    $html = (string) $this->actingAs($other)->get('/laherreria?lang=en')->assertOk()->getContent();

    expect($html)->not->toContain('data-nexo-edit-chip')
        ->and((string) publicChromeCached($page))->not->toContain('data-nexo-edit-chip');
});

test('the shared copy carries nothing of the request that rendered it (a tracking query string)', function (): void {
    $page = publicChromePage();

    $this->get('/laherreria?lang=en&fbclid=visitor-one-click-id&utm_source=ig')->assertOk();
    $cached = (string) publicChromeCached($page);

    expect($cached)->not->toContain('visitor-one-click-id')
        ->not->toContain('utm_source')
        // The language links still work: built from the page's own URL.
        ->toContain('href="'.url('/laherreria').'?lang=es"');

    // And the request itself was left as it came (later middleware may read it).
    $second = (string) $this->get('/laherreria?lang=en&fbclid=visitor-two')->assertOk()->getContent();
    expect($second)->not->toContain('visitor-two');
});

test('the owner\'s preview of an unpublished page carries the chip too, never cached', function (): void {
    $page = Page::factory()->unpublished()->create(['username' => 'borrador']);

    $response = $this->actingAs($page->user)->get('/borrador?lang=en')->assertOk();

    expect((string) $response->getContent())->toContain('data-nexo-edit-chip')->toContain('data-preview-notice');
    expect((string) $response->headers->get('Cache-Control'))->toContain('no-store');
    expect(publicChromeCached($page))->toBeNull();
});

test('the public footer follows the ink of a background the owner picked', function (): void {
    Page::factory()->create(['username' => 'oscura', 'background_type' => 'solid', 'background_start' => '#111111']);
    Page::factory()->create(['username' => 'clara', 'background_type' => 'solid', 'background_start' => '#fafafa']);
    Page::factory()->create(['username' => 'normal']);

    $ink = function (string $handle): ?string {
        $html = (string) $this->get('/'.$handle)->assertOk()->getContent();

        return preg_match('/<footer[^>]*data-nexo-public-footer[^>]*>/s', $html, $m) && preg_match('/data-ink="([a-z]+)"/', $m[0], $i) ? $i[1] : null;
    };

    expect($ink('oscura'))->toBe('light')
        ->and($ink('clara'))->toBe('dark')
        ->and($ink('normal'))->toBe('theme');
});

test('the page\'s own row (attribution, Report) has 44px targets and AA ink on the default background', function (): void {
    publicChromePage();
    config(['nexo.attribution.url' => 'https://example.com', 'nexo.attribution.label' => 'powered by example.com']);

    $html = (string) $this->get('/laherreria?lang=en')->assertOk()->getContent();

    preg_match('/<nav aria-label="About this page"(.*?)<\/nav>/s', $html, $nav);
    expect($nav[1] ?? '')->not->toBe('');
    preg_match_all('/<a [^>]*class="([^"]*)"/', $nav[1], $classes);

    // neutral-500 on neutral-100 is 4.35:1, under WCAG AA for this text size.
    expect($nav[0])->toContain('text-neutral-600')->not->toContain('text-neutral-500')
        ->and($classes[1])->toHaveCount(2);
    foreach ($classes[1] as $class) {
        expect($class)->toContain('min-h-11');
    }
});

test('Privacy and Terms are one tap away, once each, in the public footer (nexo-ui v2.2)', function (string $locale, string $privacy, string $terms): void {
    publicChromePage();

    $html = (string) $this->get('/laherreria?lang='.$locale)->assertOk()->getContent();
    preg_match('/<footer[^>]*data-nexo-public-footer.*?<\/footer>/s', $html, $footer);

    expect($footer[0] ?? '')->toContain('href="'.route('legal.privacy').'"')
        ->toContain('href="'.route('legal.terms').'"')
        ->toContain($privacy)
        ->toContain($terms)
        // The page's own row no longer repeats it: one «Privacy» per page.
        ->and(substr_count($html, 'href="'.route('legal.privacy').'"'))->toBe(1)
        ->and(substr_count($html, 'href="'.route('legal.terms').'"'))->toBe(1);
})->with([
    ['en', 'Privacy', 'Terms'],
    ['es', 'Privacidad', 'Términos'],
    ['pt', 'Privacidade', 'Termos'],
]);
