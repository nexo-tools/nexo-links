<?php

namespace App\Http\Controllers;

use App\Models\Link;
use App\Models\Page;
use App\Models\PageRedirect;
use DateTimeInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class PublicPageController extends Controller
{
    public function show(Request $request, string $username): Response|RedirectResponse
    {
        $page = Page::query()
            ->where('username', $username)
            ->with(['links', 'socialLinks'])
            ->first();

        if ($page === null) {
            return $this->redirectFromOldHandle($username);
        }

        $owner = $request->user()?->is($page->user) === true;

        if (! $page->isPublished()) {
            // An unpublished page does not exist for anybody but its owner, who
            // gets a live preview: never cached (the shared cache serves visitors)
            // and never indexed.
            abort_unless($owner, 404);

            return response($this->render($page, preview: true, owner: true))
                ->header('X-Robots-Tag', 'noindex')
                ->header('Cache-Control', 'no-store, private');
        }

        // The owner with a session gets the «Editar» chip (D8), so their render
        // is theirs alone: never written to nor read from the shared cache, and
        // never kept by the browser.
        if ($owner) {
            return response($this->render($page, owner: true))
                ->header('Cache-Control', 'no-store, private');
        }

        $html = cache()->remember(
            "page:{$page->id}:".app()->getLocale(),
            $this->cacheExpiry($page),
            fn (): string => $this->renderShared($request, $page),
        );

        return response($html);
    }

    private function render(Page $page, bool $preview = false, bool $owner = false): string
    {
        $links = $this->shownLinks($page);

        return view('pages.show', [
            'page' => $page,
            'links' => $links,
            'preview' => $preview,
            // A page that shows nothing is not something to put in a search
            // engine (the sitemap leaves it out for the same reason).
            'noindex' => $preview || ($links->isEmpty() && $page->socialLinks->isEmpty()),
            // The «Editar» chip of the public footer: the owner's render only.
            'editUrl' => $owner ? route('dashboard') : null,
        ])->render();
    }

    /**
     * The render every visitor shares (cached per page and language). Nothing
     * of the request that produced it may end up in it: no owner chip, and no
     * query string — the language links are built from the current URL, so a
     * first visitor's ?fbclid=… or ?utm_… would be served to everybody for an
     * hour. The query is set aside while rendering and put back after.
     */
    private function renderShared(Request $request, Page $page): string
    {
        $query = $request->query->all();
        $queryString = $request->server->get('QUERY_STRING');
        $request->query->replace([]);
        $request->server->set('QUERY_STRING', '');

        try {
            return $this->render($page);
        } finally {
            $request->query->replace($query);
            $request->server->set('QUERY_STRING', $queryString);
        }
    }

    /**
     * @return Collection<int, Link>
     */
    private function shownLinks(Page $page): Collection
    {
        return $page->links
            ->filter(fn (Link $link): bool => $link->isPublished() || $link->isUpcoming())
            ->values();
    }

    /**
     * A handle the page left behind keeps working for a while: 302, not 301 —
     * the redirect expires and the handle can then belong to somebody else, so
     * no browser may remember it forever.
     */
    private function redirectFromOldHandle(string $username): RedirectResponse
    {
        $redirect = PageRedirect::query()
            ->active()
            ->where('username', $username)
            ->with('page')
            ->first();

        abort_unless($redirect !== null && $redirect->page->isPublished(), 404);

        return redirect()
            ->route('page.show', $redirect->page->username, 302)
            ->header('X-Robots-Tag', 'noindex');
    }

    /**
     * Cache for up to an hour, but never past the next scheduled link
     * transition so pages publish and expire on time.
     */
    private function cacheExpiry(Page $page): DateTimeInterface
    {
        $nextTransition = $page->links
            ->flatMap(fn (Link $link): array => [$link->starts_at, $link->ends_at])
            ->filter(fn (?Carbon $moment): bool => $moment !== null && $moment->isFuture())
            ->min();

        $default = now()->addHour();

        return $nextTransition !== null && $nextTransition->lessThan($default)
            ? $nextTransition
            : $default;
    }
}
