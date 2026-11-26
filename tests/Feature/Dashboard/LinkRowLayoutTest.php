<?php

// Usability pass, F3 2026-11-26: on a phone each link row put the clicks and
// its three actions beside the title, which left the title 2–12 characters wide
// («Mi s…», «http…») at 320 and 390 px: links could not be told apart. The
// actions now take their own line under the title below `sm` and sit beside it
// from `sm` up. Verified in Chromium at 320/390/1280; this pins the wiring.

use App\Models\Link;
use App\Models\Page;

test('a link row lets its actions wrap under the title on a phone', function () {
    $page = Page::factory()->create();
    Link::factory()->create(['page_id' => $page->id, 'title' => 'Mi sitio', 'position' => 0]);

    $html = (string) $this->actingAs($page->user)->get('/dashboard')->assertOk()->getContent();

    preg_match('/<li data-link-id="\d+"[^>]*>\s*(?:\{\{--.*?--\}\}\s*)?<div class="([^"]*)">/s', $html, $row);
    preg_match('/<div class="([^"]*)" data-link-actions>/', $html, $actions);

    expect($row[1] ?? '')->toContain('flex-wrap')
        ->and($actions[1] ?? '')->toContain('w-full')
        ->and($actions[1] ?? '')->toContain('sm:w-auto');
});
