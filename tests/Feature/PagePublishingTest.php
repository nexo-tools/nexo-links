<?php

// H-nexolinks-03 (2026-11-24): the first sign-in put a page online and in the
// sitemap at an address nobody chose, with no way to hide it or move it. Now a
// new page starts unpublished, the owner publishes and hides it from the
// dashboard, and can move it to another address — the old one redirects for a
// while so what was already shared keeps landing. The pages that already exist
// stay exactly as published as they were (the migration test below).

use App\Models\Click;
use App\Models\Link;
use App\Models\Page;
use App\Models\PageRedirect;
use App\Models\SocialLink;
use App\Models\User;
use App\Services\NexoSso\NexoSsoUserResolver;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// ── The migration: existing pages stay published, exactly as they were ─────────

test('the migration publishes every page that already exists, without touching it', function () {
    $migration = require database_path('migrations/2026_11_26_000000_add_publishing_to_pages_table.php');

    // Back to the schema production has today: no published_at, no redirects.
    $migration->down();
    expect(Schema::hasColumn('pages', 'published_at'))->toBeFalse()
        ->and(Schema::hasTable('page_redirects'))->toBeFalse();

    $createdAt = '2026-08-10 12:00:00';
    $updatedAt = '2026-11-20 09:30:00';
    $users = User::factory()->count(2)->create();
    DB::table('pages')->insert([
        ['user_id' => $users[0]->id, 'username' => 'laherreria', 'theme' => 'default', 'background_type' => 'default', 'created_at' => $createdAt, 'updated_at' => $updatedAt],
        ['user_id' => $users[1]->id, 'username' => 'sin-fechas', 'theme' => 'default', 'background_type' => 'default', 'created_at' => null, 'updated_at' => null],
    ]);
    $before = DB::table('pages')->orderBy('id')->get();

    $migration->up();

    $after = DB::table('pages')->orderBy('id')->get();
    expect($after)->toHaveCount(2);

    foreach ($after as $i => $row) {
        // Published…
        expect($row->published_at)->not->toBeNull();

        // …and nothing else moved: same handle, same timestamps (the sitemap's
        // lastmod comes from updated_at), same design.
        foreach ((array) $before[$i] as $column => $value) {
            expect($row->{$column})->toBe($value, "pages.{$column} changed for {$row->username}");
        }
    }

    // Dated by the page's own creation, not by the deploy.
    expect((string) $after[0]->published_at)->toBe($createdAt);

    // And they answer to visitors exactly as before.
    Link::factory()->create(['page_id' => $after[0]->id, 'title' => 'Fechas']);
    $this->get('/laherreria')->assertOk()->assertSee('Fechas')->assertDontSee('name="robots"', false);

    // Idempotent re-run of the backfill: rows already published keep their date.
    DB::table('pages')->whereNull('published_at')
        ->update(['published_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)')]);
    expect((string) DB::table('pages')->where('username', 'laherreria')->value('published_at'))->toBe($createdAt);
});

// ── New pages start unpublished ───────────────────────────────────────────────

test('a page created by registration starts unpublished', function () {
    $this->post('/register', [
        'name' => 'Ada',
        'username' => 'ada',
        'email' => 'ada@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    expect(Page::query()->where('username', 'ada')->firstOrFail()->isPublished())->toBeFalse();
});

test('a page provisioned by Nexo ID starts unpublished', function () {
    $user = app(NexoSsoUserResolver::class)->resolve([
        'sub' => 'sub-new', 'email' => 'new@example.com', 'email_verified' => true, 'name' => 'Cuenta Nueva',
    ]);

    expect($user->page->isPublished())->toBeFalse();
});

test('an unpublished page is a 404 for visitors and leaves no trace for search engines', function () {
    $page = Page::factory()->unpublished()->create(['username' => 'hidden-one']);
    Link::factory()->create(['page_id' => $page->id]);

    $this->get('/hidden-one')->assertNotFound();
    $this->get('/sitemap.xml')->assertOk()->assertDontSee('/hidden-one');

    // Another signed-in person is a visitor too.
    $this->actingAs(User::factory()->create())->get('/hidden-one')->assertNotFound();
});

test('the owner previews an unpublished page: uncached, noindex, with a notice', function () {
    $page = Page::factory()->unpublished()->create(['username' => 'mine']);
    Link::factory()->create(['page_id' => $page->id, 'title' => 'Draft link']);

    $response = $this->actingAs($page->user)->get('/mine');

    $response->assertOk()
        ->assertSee('Draft link')
        ->assertSee('data-preview-notice', false)
        ->assertSee('<meta name="robots" content="noindex">', false)
        ->assertSee(route('dashboard'))
        ->assertHeader('X-Robots-Tag', 'noindex');
    expect($response->headers->get('Cache-Control'))->toContain('no-store');

    // The preview never lands in the cache that serves visitors.
    expect(cache()->has("page:{$page->id}:".app()->getLocale()))->toBeFalse();
});

test('links and reports of an unpublished page are not reachable by visitors', function () {
    $page = Page::factory()->unpublished()->create();
    $link = Link::factory()->create(['page_id' => $page->id, 'url' => 'https://example.com/x']);

    $this->get(route('link.visit', $link))->assertNotFound();
    $this->get(route('report.create', $page->username))->assertNotFound();
    $this->post(route('report.store', $page->username), ['reason' => 'spam'])->assertNotFound();

    // The owner testing the preview gets through, and does not pad the numbers.
    $this->actingAs($page->user)->get(route('link.visit', $link))->assertRedirect('https://example.com/x');
    expect(Click::query()->count())->toBe(0);
});

// ── Publish and hide from the dashboard ───────────────────────────────────────

test('the dashboard says the page is not published and offers to publish it', function () {
    $page = Page::factory()->unpublished()->create();

    $this->actingAs($page->user)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-page-status="unpublished"', false)
        ->assertSee('Publish my page')
        ->assertSee(route('page.show', $page->username))
        ->assertSee('Preview my page')
        ->assertSee('data-share-unpublished', false)
        ->assertDontSee('Hide my page');
});

test('the dashboard says the page is online, at which address, and offers to hide it', function () {
    $page = Page::factory()->create();

    $this->actingAs($page->user)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-page-status="published"', false)
        ->assertSee('It is online at this address: anyone with the link can see it.')
        ->assertSee('Hide my page')
        ->assertSee('Change address')
        ->assertDontSee('Publish my page')
        ->assertDontSee('data-share-unpublished', false);
});

test('the owner publishes the page and visitors can see it', function () {
    $page = Page::factory()->unpublished()->create(['username' => 'launch']);
    Link::factory()->create(['page_id' => $page->id]);
    cache()->put('sitemap', 'stale');

    $this->actingAs($page->user)
        ->patch(route('page.visibility'), ['published' => 1])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('status', 'page-published');

    expect($page->fresh()->isPublished())->toBeTrue()
        ->and(cache()->get('sitemap'))->toBeNull();

    auth()->logout();
    $this->get('/launch')->assertOk()->assertDontSee('data-preview-notice', false);
    $this->get('/sitemap.xml')->assertSee('/launch');
});

test('the owner hides a published page and the cached copy goes with it', function () {
    $page = Page::factory()->create(['username' => 'was-public']);
    Link::factory()->create(['page_id' => $page->id]);

    $this->get('/was-public')->assertOk(); // warm the visitor cache

    $this->actingAs($page->user)
        ->patch(route('page.visibility'), ['published' => 0])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('status', 'page-unpublished');

    expect($page->fresh()->isPublished())->toBeFalse();

    auth()->logout();
    $this->get('/was-public')->assertNotFound();
});

test('publishing twice keeps the first publication date', function () {
    $page = Page::factory()->create(['published_at' => Carbon::parse('2026-01-01 10:00:00')]);

    $this->actingAs($page->user)->patch(route('page.visibility'), ['published' => 1]);

    expect($page->fresh()->published_at->toDateTimeString())->toBe('2026-01-01 10:00:00');
});

test('visibility needs a signed-in, verified owner and a boolean', function () {
    $this->patch(route('page.visibility'), ['published' => 1])->assertRedirect('/login');

    $page = Page::factory()->create();
    $this->actingAs($page->user)
        ->patch(route('page.visibility'), ['published' => 'maybe'])
        ->assertSessionHasErrors('published');
});

// ── Change the address ────────────────────────────────────────────────────────

test('moving a published page redirects the old address for a while', function () {
    $this->freezeTime();
    $page = Page::factory()->create(['username' => 'old-name']);
    Link::factory()->create(['page_id' => $page->id, 'title' => 'Still here']);

    $this->actingAs($page->user)
        ->patch(route('page.address'), ['username' => 'new-name'])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('status', 'address-updated-redirecting');

    expect($page->fresh()->username)->toBe('new-name');

    auth()->logout();
    $this->get('/new-name')->assertOk()->assertSee('Still here');

    // 302 on purpose: the handle is only parked, a 301 would be remembered forever.
    $this->get('/old-name')->assertStatus(302)->assertRedirect(route('page.show', 'new-name'));

    // The QR code and the dashboard follow the new address.
    $this->actingAs($page->user)->get(route('dashboard'))->assertSee(route('page.show', 'new-name'));

    // After the grace period, the old address is gone.
    $this->travel(Page::REDIRECT_DAYS)->days();
    $this->travel(1)->minutes();
    auth()->logout();
    $this->get('/old-name')->assertNotFound();
});

test('a redirect only works while the page is published', function () {
    $page = Page::factory()->create(['username' => 'first']);
    $page->changeUsername('second');
    $page->forceFill(['published_at' => null])->save();

    $this->get('/first')->assertNotFound();
});

test('nobody else can take an address that is still redirecting', function () {
    $page = Page::factory()->create(['username' => 'parked']);
    $page->changeUsername('moved');
    $other = Page::factory()->create();

    $this->actingAs($other->user)
        ->patch(route('page.address'), ['username' => 'parked'])
        ->assertSessionHasErrorsIn('address', 'username');

    $this->post('/logout');
    $this->post('/register', [
        'name' => 'Squatter',
        'username' => 'parked',
        'email' => 'squatter@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors('username');

    // Nexo ID provisioning steers around it as well.
    $user = app(NexoSsoUserResolver::class)->resolve([
        'sub' => 'sub-parked', 'email' => 'p@example.com', 'email_verified' => true, 'name' => 'Parked',
    ]);
    expect($user->page->username)->not->toBe('parked');
});

test('the owner can take back an address it left behind', function () {
    $page = Page::factory()->create(['username' => 'back-and']);
    $page->changeUsername('forth');

    $this->actingAs($page->user)
        ->patch(route('page.address'), ['username' => 'back-and'])
        ->assertSessionHasNoErrors();

    expect($page->fresh()->username)->toBe('back-and')
        ->and(PageRedirect::query()->where('username', 'back-and')->exists())->toBeFalse()
        ->and(PageRedirect::query()->where('username', 'forth')->value('page_id'))->toBe($page->id);

    // No loop: the current address serves the page, the other one redirects to it.
    auth()->logout();
    $this->get('/back-and')->assertOk();
    $this->get('/forth')->assertRedirect(route('page.show', 'back-and'));
});

test('an expired redirect frees the address for somebody else', function () {
    $page = Page::factory()->create(['username' => 'freed']);
    $page->changeUsername('elsewhere');
    $this->travel(Page::REDIRECT_DAYS + 1)->days();

    $other = Page::factory()->create();
    $this->actingAs($other->user)
        ->patch(route('page.address'), ['username' => 'freed'])
        ->assertSessionHasNoErrors();

    expect($other->fresh()->username)->toBe('freed');
});

test('a page holds at most MAX_REDIRECTS old addresses', function () {
    $page = Page::factory()->create(['username' => 'name-0']);

    foreach (range(1, Page::MAX_REDIRECTS + 2) as $i) {
        $page->changeUsername("name-{$i}");
    }

    expect($page->redirects()->count())->toBe(Page::MAX_REDIRECTS)
        // The newest ones survive.
        ->and($page->redirects()->pluck('username')->sort()->values()->all())
        ->toBe(collect(range(2, Page::MAX_REDIRECTS + 1))->map(fn (int $i): string => "name-{$i}")->all());
});

test('moving an unpublished page parks nothing: nobody had the address', function () {
    $page = Page::factory()->unpublished()->create(['username' => 'draft-handle']);

    $this->actingAs($page->user)
        ->patch(route('page.address'), ['username' => 'chosen-handle'])
        ->assertSessionHas('status', 'address-updated');

    expect(PageRedirect::query()->count())->toBe(0);

    // The form says so instead of warning about a redirect.
    $this->get(route('dashboard'))->assertDontSee('data-address-warning', false);
});

test('the new address follows the username rules', function (string $username) {
    Page::factory()->create(['username' => 'someone-else']);
    $page = Page::factory()->create(['username' => 'mine-now']);

    $this->actingAs($page->user)
        ->from(route('dashboard'))
        ->patch(route('page.address'), ['username' => $username])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasErrorsIn('address', 'username');

    expect($page->fresh()->username)->toBe('mine-now');

    // Back on the dashboard, the form reopens with the error.
    $this->from(route('dashboard'))
        ->followingRedirects()
        ->patch(route('page.address'), ['username' => $username])
        ->assertOk()
        ->assertSee('editingAddress: true', false);
})->with([
    'taken' => 'someone-else',
    'reserved' => 'dashboard',
    'bad format' => 'Not Valid',
    'too short' => 'ab',
    'too long' => str_repeat('a', 31),
]);

test('keeping the same address changes nothing', function () {
    $page = Page::factory()->create(['username' => 'same-same']);

    $this->actingAs($page->user)
        ->patch(route('page.address'), ['username' => 'same-same'])
        ->assertSessionHasNoErrors();

    expect(PageRedirect::query()->count())->toBe(0);
});

test('the address form warns that the old link stops working', function () {
    $page = Page::factory()->create();

    $this->actingAs($page->user)->get(route('dashboard'))
        ->assertSee('data-address-warning', false)
        ->assertSee(__('The current address stops working: for :days days it redirects to the new one, and after that it is gone. Update the links and QR codes you already shared.', ['days' => Page::REDIRECT_DAYS]));
});

// ── Search engines: only what a visitor can see ───────────────────────────────

test('a published page that shows nothing is noindex and out of the sitemap', function () {
    $empty = Page::factory()->create(['username' => 'empty-page']);
    Link::factory()->hidden()->create(['page_id' => $empty->id]);

    $this->get('/empty-page')->assertOk()->assertSee('<meta name="robots" content="noindex">', false);
    $this->get('/sitemap.xml')->assertDontSee('/empty-page');
});

test('a page with links or only social icons is indexable and in the sitemap', function () {
    $withLinks = Page::factory()->create(['username' => 'with-links']);
    Link::factory()->create(['page_id' => $withLinks->id]);
    $withSocials = Page::factory()->create(['username' => 'with-socials']);
    SocialLink::factory()->create(['page_id' => $withSocials->id]);
    $withCountdown = Page::factory()->create(['username' => 'with-countdown']);
    Link::factory()->scheduled(now()->addDay())->create(['page_id' => $withCountdown->id, 'show_countdown' => true]);

    foreach (['with-links', 'with-socials', 'with-countdown'] as $username) {
        $this->get("/{$username}")->assertOk()->assertDontSee('name="robots"', false);
    }

    $this->get('/sitemap.xml')
        ->assertSee('/with-links')
        ->assertSee('/with-socials')
        ->assertSee('/with-countdown');
});

test('the landing only offers the example page while it is published', function () {
    config(['nexo.example_username' => 'example-page']);
    Page::factory()->unpublished()->create(['username' => 'example-page']);

    $this->get('/')->assertOk()->assertDontSee('See a live example');
});
