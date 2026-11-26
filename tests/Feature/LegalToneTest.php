<?php

// The legal pages speak the family register, tuteo neutro (STANDARD «Contenido
// base»), like every other screen. Nexo Links' own Spanish text said «aceptás»
// and «cuando entrás a tu cuenta» until nexo-ui v2.2 swept the voseo out of the
// template's legal base (2026-11-26).

test('the Spanish privacy and terms pages have no voseo', function (string $route): void {
    $html = (string) $this->get(route($route).'?lang=es')->assertOk()->getContent();
    $text = html_entity_decode(strip_tags($html));

    expect($text)->not->toMatch('/\b(sos|podés|tenés|querés|necesitás|aceptás|entrás|iniciás|creás|decí|usás|elegís|escribinos|contactanos|leé|mirá)\b/iu');
})->with(['legal.privacy', 'legal.terms']);
