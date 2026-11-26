<?php

// Nexo Links' own side of the chrome v2 (the family guardians live in
// tests/Feature/Nexo): the local «Perfil» moved into the account menu and the
// phone sheet, the app's nav rides the one header on every page, the 404 knows
// who is signed in at any depth, and the header fits a 320px phone
// (H-nexolinks-02: the name button used to run from 318 to 511px).

use App\Models\Page;
use App\Models\User;
use App\Support\NexoChrome;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;

uses(RefreshDatabase::class);

function linksChromeOwner(): User
{
    return Page::factory()->create(['username' => 'laherreria'])->user;
}

test('the account menu and the phone sheet carry «Perfil» right after «Tus enlaces»', function (bool $sso): void {
    config(['nexo-sso.enabled' => $sso, 'nexo-sso.issuer' => 'https://id.example.test']);
    app()->setLocale('es');
    $this->actingAs(linksChromeOwner());

    foreach (['<x-nexo-account-menu />' => ['data-nexo-account-panel', 'data-nexo-account-app'], '<x-nexo-header />' => ['data-nexo-sheet-panel', 'data-nexo-sheet-account']] as $component => [$panel, $account]) {
        $html = Blade::render($component);
        $panelAt = strpos($html, $panel);
        $accountAt = strpos($html, $account);

        expect($panelAt)->not->toBeFalse()
            ->and($accountAt)->not->toBeFalse()
            ->and($accountAt)->toBeGreaterThan($panelAt);
        expect(preg_match('/<a href="'.preg_quote(route('profile.edit'), '/').'"[^>]*'.$account.'[^>]*>\s*Perfil\s*</s', $html))->toBe(1, "{$component}: «Perfil» does not open /profile.");
        expect(str_contains($html, '>Tus enlaces<'))->toBeTrue("{$component}: the panel is not «Tus enlaces».");
    }

    // «Tu cuenta Nexo ID» only with SSO on (standalone there is no Nexo ID).
    expect(str_contains(Blade::render('<x-nexo-account-menu />'), 'data-nexo-account-nexoid'))->toBe($sso);
})->with(['sso on' => true, 'standalone' => false]);

test('the header of every page carries the Links · Estadísticas · Diseño nav with a session, and none for a guest', function (): void {
    $owner = linksChromeOwner();

    foreach (['/', '/help', '/privacidad', '/dashboard', '/nexo-links/missing'] as $url) {
        $guest = (string) $this->get($url)->getContent();
        expect($guest)->not->toContain('href="'.route('analytics').'" class="nexo-header__link"');
    }

    $this->actingAs($owner);
    foreach (['/', '/help', '/privacidad', '/dashboard', '/analytics', '/design', '/profile', '/nexo-links/missing'] as $url) {
        $html = (string) $this->get($url)->getContent();
        foreach (['dashboard', 'analytics', 'design.edit'] as $route) {
            expect(substr_count($html, 'href="'.route($route).'" class="nexo-header__link"'))
                ->toBe(2, "[{$url}] does not carry [{$route}] in the header bar and in the phone sheet.");
        }
    }
});

test('the panel no longer has its own phone tab row next to the sheet', function (): void {
    $html = (string) $this->actingAs(linksChromeOwner())->get('/dashboard')->assertOk()->getContent();

    // One «Navegación principal» in the bar, one in the sheet — the old third
    // one (a tab row under the header) duplicated the sheet on phones.
    expect(substr_count($html, 'aria-label="'.e(__('nexo.nav.primary')).'"'))->toBe(2);
});

test('a 404 at any depth renders with the chrome and the account of whoever is signed in', function (string $url): void {
    $this->actingAs(linksChromeOwner());

    $html = (string) $this->get($url)->assertNotFound()->getContent();

    expect($html)->toContain('data-nexo-header')
        ->toContain('data-nexo-account-menu')
        ->toContain('data-nexo-sheet');
})->with([
    'unknown handle (the /{username} catch-all)' => '/nadie-con-este-nombre',
    'two segments (the fallback route)' => '/laherreria/algo',
    'three segments' => '/a/b/c',
    'a segment the handle pattern rejects' => '/No_Valido-',
]);

test('a guest\'s two-segment 404 is a 404 — never a bounce to Nexo ID', function (): void {
    config(['nexo-sso.enabled' => true, 'nexo-sso.silent' => true, 'nexo-sso.issuer' => 'https://nexoid.test']);

    $this->withCookie((string) config('session.cookie'), 'returning-visitor')
        ->get('/laherreria/apple-touch-icon.png')
        ->assertNotFound();
});

test('tab titles read «<Página> — Nexo Links» in the panel and «@handle — Nexo Links» on a public page', function (): void {
    $owner = linksChromeOwner();
    app()->setLocale('es');

    $title = fn (string $html): string => preg_match('/<title>(.*?)<\/title>/s', $html, $m) ? trim(html_entity_decode($m[1])) : '';

    expect($title((string) $this->get('/laherreria')->getContent()))->toBe('@laherreria — '.NexoChrome::brand());

    $this->actingAs($owner);
    foreach (['/dashboard' => 'Links', '/analytics' => 'Estadísticas', '/design' => 'Diseño', '/profile' => 'Perfil'] as $url => $page) {
        expect($title((string) $this->get($url.'?lang=es')->getContent()))->toBe($page.' — '.NexoChrome::brand(), "[{$url}]");
    }
});
