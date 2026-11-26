<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $xml = cache()->remember('sitemap', now()->addHour(), function (): string {
            $urls = collect([
                ['loc' => url('/'), 'lastmod' => null],
                ['loc' => route('help'), 'lastmod' => null],
                ['loc' => route('legal.privacy'), 'lastmod' => null],
                ['loc' => route('legal.terms'), 'lastmod' => null],
            ])->concat(
                // Only what a visitor can actually see: published, and showing at
                // least one link or social icon (an empty page is noindex too).
                // Mirrors Link::isPublished() || Link::isUpcoming().
                Page::query()
                    ->published()
                    ->where(fn (Builder $query) => $query
                        ->whereHas('links', fn (Builder $links) => $links
                            ->where('is_visible', true)
                            ->where(fn (Builder $window) => $window
                                ->where(fn (Builder $live) => $live
                                    ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
                                    ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now())))
                                ->orWhere(fn (Builder $upcoming) => $upcoming
                                    ->where('show_countdown', true)
                                    ->where('starts_at', '>', now()))))
                        ->orWhereHas('socialLinks'))
                    ->latest('updated_at')
                    ->limit(5000)
                    ->get()
                    ->map(fn (Page $page): array => [
                        'loc' => route('page.show', $page->username),
                        'lastmod' => $page->updated_at?->toAtomString(),
                    ]),
            );

            $entries = $urls->map(function (array $url): string {
                $lastmod = $url['lastmod'] !== null ? "<lastmod>{$url['lastmod']}</lastmod>" : '';

                return '<url><loc>'.e($url['loc']).'</loc>'.$lastmod.'</url>';
            })->implode('');

            return '<?xml version="1.0" encoding="UTF-8"?>'
                .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
                .$entries
                .'</urlset>';
        });

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }
}
