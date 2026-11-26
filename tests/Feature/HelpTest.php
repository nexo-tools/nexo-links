<?php

use App\Models\Page;

test('the help center renders the FAQs', function () {
    $this->get('/help')
        ->assertOk()
        ->assertSee(__('nexo.help.title'))
        ->assertSeeInOrder([
            'How do I create my page?',
            'How do I add and reorder my links?',
            'How do the social icons work?',
            'What do the analytics show, and do they track visitors?',
            'How do I share my page?',
        ]);
});

test('the help center is translated', function () {
    $this->get('/help?lang=es')->assertOk()->assertSee('Centro de ayuda')->assertSee('¿Cómo creo mi página?');
    $this->get('/help?lang=pt')->assertOk()->assertSee('Central de ajuda')->assertSee('Como crio a minha página?');
});

test('the landing links to the help page', function () {
    $this->get('/')->assertOk()->assertSee(route('help'));
});

test('the dashboard menu links to the help page', function () {
    $page = Page::factory()->create();

    $this->actingAs($page->user)->get('/dashboard')->assertOk()->assertSee(route('help'));
});

// H-nexolinks-14: the help mixed voseo ("tocá", "ponele", "arrastrá", "usá")
// with the tuteo of the rest of the panel (STANDARD.md: tuteo neutro).
test('the Spanish help speaks in tuteo, like the panel', function () {
    $faqs = collect(trans('help.faqs', [], 'es'))->flatten()->implode(' ');

    expect($faqs)->not->toMatch('/\b(tocá|ponele|arrastrá|usá|elegí|podés|tenés|querés|escribinos|agregá|cambiá)\b/iu');
});

// H-nexolinks-03: the help said "your page is live immediately" and "choose a
// username", neither of which is true any more.
test('the help explains publishing, hiding and changing the address', function () {
    $this->get('/help')->assertOk()
        ->assertSee('It starts unpublished')
        ->assertSee('Can I change the address of my page, or hide it?')
        // The redirect window quoted in the help is the one the code applies.
        ->assertSee('for '.Page::REDIRECT_DAYS.' days');

    foreach (['es', 'pt'] as $locale) {
        $faqs = collect(trans('help.faqs', [], $locale))->flatten()->implode(' ');
        expect($faqs)->toContain((string) Page::REDIRECT_DAYS);
    }
});
