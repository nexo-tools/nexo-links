<?php

// H-nexolinks-10 (2026-11-24): Design had no preview — seeing a palette meant
// saving and opening the page — and leaving with unsaved changes dropped them
// without a word. The form is now a live editor (resources/js/design-editor.js)
// with a preview of the page and a leave-guard; its first section no longer
// shares the name "Profile" with the account page.
//
// The behaviour itself was verified in a real browser (Chromium + WebKit);
// these tests pin the wiring a refactor could silently drop.

use App\Models\Link;
use App\Models\Page;

test('the design page renders the live preview, fed with the page as it is', function () {
    $page = Page::factory()->create(['username' => 'preview-me', 'bio' => 'Hola', 'theme' => 'ocean']);
    Link::factory()->highlighted()->create(['page_id' => $page->id, 'title' => 'Visible link', 'position' => 0]);
    Link::factory()->hidden()->create(['page_id' => $page->id, 'title' => 'Hidden link', 'position' => 1]);

    $html = $this->actingAs($page->user)->get('/design')
        ->assertOk()
        ->assertSee('data-design-preview', false)
        ->assertSee('x-data="designEditor(', false)
        ->assertSee('Preview')
        ->getContent();

    // The editor state carries what the preview draws, and only what a visitor
    // would see: the hidden link is not sketched.
    preg_match('/designEditor\(JSON\.parse\(\'(.+?)\'\)\)/s', $html, $match);
    $state = json_decode(json_decode('"'.$match[1].'"'), true);

    expect($state)->toMatchArray([
        'bio' => 'Hola',
        'theme' => 'ocean',
        'username' => 'preview-me',
        'dirty' => false,
    ])
        ->and($state['links'])->toBe([['title' => 'Visible link', 'highlighted' => true]])
        ->and($state['themes'])->toHaveKey('ocean');
});

test('every design field feeds the preview', function () {
    $page = Page::factory()->create();

    $this->actingAs($page->user)->get('/design')
        ->assertOk()
        ->assertSee('x-model="bio"', false)
        ->assertSee('x-model="theme"', false)
        ->assertSee('x-model="backgroundType"', false)
        ->assertSee('x-model="backgroundStart"', false)
        ->assertSee('x-model="backgroundEnd"', false)
        ->assertSee("pickImage('avatar', \$event)", false)
        ->assertSee("pickImage('banner', \$event)", false);
});

test('the form is guarded against leaving with unsaved changes', function () {
    $page = Page::factory()->create();

    $this->actingAs($page->user)->get('/design')
        ->assertOk()
        ->assertSee('data-unsaved-guard', false)
        ->assertSee('data-unsaved-notice', false)
        ->assertSee('You have unsaved changes.')
        ->assertSee('Discard changes');

    // The guard lives in the editor component, registered with Alpine.
    $js = (string) file_get_contents(resource_path('js/design-editor.js'));
    expect($js)->toContain("addEventListener('beforeunload'")
        ->toContain('this.dirty && !this.sending');
    expect((string) file_get_contents(resource_path('js/app.js')))
        ->toContain("Alpine.data('designEditor', designEditor)");
});

test('a failed save keeps what was typed and counts as unsaved', function () {
    $page = Page::factory()->create(['bio' => 'Saved bio']);

    $html = $this->actingAs($page->user)
        ->from('/design')
        ->followingRedirects()
        ->patch('/design', ['bio' => 'Typed but invalid', 'theme' => 'not-a-theme', 'background_type' => 'default'])
        ->assertOk()
        ->getContent();

    preg_match('/designEditor\(JSON\.parse\(\'(.+?)\'\)\)/s', $html, $match);
    $state = json_decode(json_decode('"'.$match[1].'"'), true);

    expect($state['bio'])->toBe('Typed but invalid')
        ->and($state['dirty'])->toBeTrue();
});

test('the first design section is the page header, not a second "Profile"', function () {
    $page = Page::factory()->create();

    $this->actingAs($page->user)->get('/design?lang=es')
        ->assertOk()
        ->assertSee('Encabezado de la página')
        ->assertDontSee('<h3 class="font-medium text-ink">Perfil</h3>', false);
});

test('the preview mirrors the public page ink rule', function () {
    // Page::hasLightBackground() and the editor's isLight() must agree, or the
    // preview would draw dark text where the page draws light text.
    $js = (string) file_get_contents(resource_path('js/design-editor.js'));

    expect($js)->toContain('(r * 299 + g * 587 + b * 114) / 1000 >= 128');
    expect((string) file_get_contents(app_path('Models/Page.php')))
        ->toContain('($r * 299 + $g * 587 + $b * 114) / 1000 >= 128');
});
