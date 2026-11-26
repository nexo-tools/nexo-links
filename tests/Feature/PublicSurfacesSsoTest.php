<?php

// The visitor surfaces of Nexo Links never bounce through Nexo ID: a public
// page /{username}, a click redirect /l/{link} and the report form. They are a
// visitor's, not a Nexo user's (D8), so the silent sign-in and the 15-minute
// re-validation leave them alone — config('nexo-sso.silent_excluded*'), the
// adaptation point of the sso-client template. Without these exclusions a
// returning visitor of somebody's page would take a detour through Nexo ID
// (prompt=none) before seeing it, and a click on a link would too.
//
// Each case has its control: the landing does bounce, so the exclusion is what
// is being pinned, not a switched-off SSO.

use App\Models\Link;
use App\Models\Page;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/NexoSso/NexoSsoTestSupport.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config([
        'nexo-sso.enabled' => true,
        'nexo-sso.silent' => true,
        'nexo-sso.issuer' => 'https://nexoid.test',
        'nexo-sso.client_id' => '11111111-2222-3333-4444-555555555555',
        'nexo-sso.recheck_minutes' => 15,
    ]);
});

/** A returning visitor: the request presents this app's session cookie. */
function publicSurfacesReturningVisitor(TestCase $test): TestCase
{
    return $test->withCookie((string) config('session.cookie'), 'previously-issued');
}

test('a returning visitor of a public page, a link click or the report form is never sent through the silent sign-in', function (): void {
    $page = Page::factory()->create(['username' => 'laherreria']);
    $link = Link::factory()->create(['page_id' => $page->id, 'url' => 'https://example.com/reservas']);

    publicSurfacesReturningVisitor($this)->get('/laherreria')->assertOk();
    publicSurfacesReturningVisitor($this)->get("/l/{$link->id}")->assertRedirect('https://example.com/reservas');
    publicSurfacesReturningVisitor($this)->get('/report/laherreria')->assertOk();

    // Control: the landing does try it, once per session.
    publicSurfacesReturningVisitor($this)->get('/')->assertRedirect(route('nexo-sso.silent', ['to' => '/']));
});

test('the owner whose Nexo ID check is old sees their public page without a re-validation bounce', function (): void {
    nexoSsoFakeProvider();
    $user = User::factory()->create();
    $page = Page::factory()->for($user)->create(['username' => 'laherreria']);
    $link = Link::factory()->create(['page_id' => $page->id, 'url' => 'https://example.com/reservas']);
    $session = nexoSsoSignedIn($this, $user, checkedAgo: 16 * 60);

    $this->withSession($session)->get('/laherreria')->assertOk()->assertSee('data-nexo-edit-chip', false);
    $this->withSession($session)->get("/l/{$link->id}")->assertRedirect('https://example.com/reservas');
    $this->withSession($session)->get('/report/laherreria')->assertOk();

    // Control: the panel does re-validate.
    $this->withSession($session)->get('/dashboard')
        ->assertRedirect(route('nexo-sso.recheck', ['to' => '/dashboard']));
});

test('the back-channel revocations are pruned every day, inline (no subprocess on this hosting)', function (): void {
    $events = collect(app(Schedule::class)->events());

    $prune = $events->first(fn ($event): bool => $event->description === 'nexo-sso-prune');

    expect($prune)->not->toBeNull('routes/console.php does not schedule nexo-sso:prune: revocations would pile up forever.')
        ->and($prune->expression)->toBe('0 0 * * *');

    // And it is the prune that runs: an expired revocation goes, a live one stays.
    DB::table('nexo_sso_revocations')->insert([
        ['sid' => 'old', 'sub' => null, 'revoked_at' => now()->subDays(2), 'expires_at' => now()->subDay()],
        ['sid' => 'live', 'sub' => null, 'revoked_at' => now(), 'expires_at' => now()->addDay()],
    ]);

    $prune->run(app());

    expect(DB::table('nexo_sso_revocations')->pluck('sid')->all())->toBe(['live']);
});
