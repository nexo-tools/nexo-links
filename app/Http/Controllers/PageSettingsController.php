<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Rules\Username;
use App\Rules\UsernameAvailable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The two things about a page that are not its content: whether it is out
 * there, and at which address. Both live on the dashboard, next to the URL.
 */
class PageSettingsController extends Controller
{
    public function visibility(Request $request): RedirectResponse
    {
        $page = $this->pageOf($request);

        $validated = $request->validate([
            'published' => ['required', 'boolean'],
        ]);

        $publish = (bool) $validated['published'];

        if ($publish !== $page->isPublished()) {
            $page->forceFill(['published_at' => $publish ? now() : null])->save();
        }

        return redirect()
            ->route('dashboard')
            ->with('status', $publish ? 'page-published' : 'page-unpublished');
    }

    public function address(Request $request): RedirectResponse
    {
        $page = $this->pageOf($request);

        $validated = $request->validateWithBag('address', [
            'username' => ['required', 'string', 'min:3', 'max:30', new Username, new UsernameAvailable($page)],
        ], [], ['username' => __('public username')]);

        $redirect = $page->changeUsername($validated['username']);

        return redirect()
            ->route('dashboard')
            ->with('status', $redirect !== null ? 'address-updated-redirecting' : 'address-updated');
    }

    private function pageOf(Request $request): Page
    {
        $page = $request->user()?->page;
        abort_if($page === null, 404);

        return $page;
    }
}
