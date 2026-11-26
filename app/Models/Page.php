<?php

namespace App\Models;

use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @property string $username
 * @property string|null $bio
 * @property string|null $avatar_path
 * @property string|null $banner_path
 * @property string $theme
 * @property string $background_type
 * @property string|null $background_start
 * @property string|null $background_end
 * @property Carbon|null $published_at
 */
#[Fillable([
    'username',
    'bio',
    'avatar_path',
    'banner_path',
    'theme',
    'background_type',
    'background_start',
    'background_end',
])]
class Page extends Model
{
    /** @use HasFactory<PageFactory> */
    use HasFactory;

    /**
     * How long a handle the page left behind keeps redirecting to the new one
     * (and stays out of anybody else's reach).
     */
    public const int REDIRECT_DAYS = 90;

    /**
     * Old handles a page can hold at once. Without a cap, renaming in a loop
     * would park any number of names for three months.
     */
    public const int MAX_REDIRECTS = 3;

    protected static function booted(): void
    {
        static::saved(function (Page $page): void {
            $page->flushCache();

            // The sitemap lists only published pages under their current handle.
            if ($page->wasChanged(['username', 'published_at'])) {
                cache()->forget('sitemap');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null;
    }

    /**
     * @param  Builder<Page>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->whereNotNull('published_at');
    }

    /**
     * Whether a handle is already somebody's: a live page, or an old handle
     * another page still redirects from. `$except` is the page asking, which can
     * always take back a handle it left behind.
     */
    public static function handleIsTaken(string $username, ?Page $except = null): bool
    {
        $page = static::query()
            ->where('username', $username)
            ->when($except !== null, fn (Builder $query) => $query->whereKeyNot($except->getKey()))
            ->exists();

        return $page || PageRedirect::query()
            ->active()
            ->where('username', $username)
            ->when($except !== null, fn (Builder $query) => $query->where('page_id', '!=', $except->getKey()))
            ->exists();
    }

    /**
     * Move the page to a new handle. While the page is published the old handle
     * keeps redirecting for REDIRECT_DAYS, so what was already shared (links,
     * printed QR codes) still lands here; an unpublished page has nothing out
     * there to protect, so it does not park the name. Returns the redirect, if
     * one was created.
     */
    public function changeUsername(string $username): ?PageRedirect
    {
        $old = $this->username;

        if ($username === $old) {
            return null;
        }

        return DB::transaction(function () use ($old, $username): ?PageRedirect {
            // The new handle is the page's own now: drop a redirect it held for
            // it, and any expired leftover row whose unique index would get in
            // the way of somebody else later.
            PageRedirect::query()
                ->where('username', $username)
                ->where(fn (Builder $query) => $query->where('page_id', $this->getKey())->orWhere('expires_at', '<=', now()))
                ->delete();

            $this->update(['username' => $username]);

            if (! $this->isPublished()) {
                return null;
            }

            PageRedirect::query()->where('username', $old)->delete();

            $redirect = $this->redirects()->create([
                'username' => $old,
                'expires_at' => now()->addDays(self::REDIRECT_DAYS),
            ]);

            // Keep the newest MAX_REDIRECTS; expired ones go too.
            $keep = $this->redirects()->active()->latest('id')->limit(self::MAX_REDIRECTS)->pluck('id');
            $this->redirects()->whereNotIn('id', $keep)->delete();

            return $redirect;
        });
    }

    /**
     * Forget the cached public page in every locale.
     */
    public function flushCache(): void
    {
        foreach (array_keys(config('nexo.locales')) as $locale) {
            cache()->forget("page:{$this->id}:{$locale}");
        }
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Link, $this>
     */
    public function links(): HasMany
    {
        return $this->hasMany(Link::class)->orderBy('position');
    }

    /**
     * @return HasMany<SocialLink, $this>
     */
    public function socialLinks(): HasMany
    {
        return $this->hasMany(SocialLink::class)->orderBy('position');
    }

    /**
     * @return HasMany<PageRedirect, $this>
     */
    public function redirects(): HasMany
    {
        return $this->hasMany(PageRedirect::class);
    }

    /**
     * @return HasMany<Report, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    /**
     * Inline CSS for a custom background, or null to use the default one.
     */
    public function backgroundCss(): ?string
    {
        return match ($this->background_type) {
            'solid' => $this->background_start !== null
                ? "background: {$this->background_start}"
                : null,
            'gradient' => $this->background_start !== null && $this->background_end !== null
                ? "background: linear-gradient(160deg, {$this->background_start}, {$this->background_end})"
                : null,
            default => null,
        };
    }

    /**
     * Whether a custom background is light, to pick a readable ink color.
     * Uses the YIQ brightness formula on the (top) background color.
     */
    public function hasLightBackground(): bool
    {
        $hex = $this->background_start;

        if ($hex === null || preg_match('/^#[0-9a-f]{6}$/i', $hex) !== 1) {
            return true;
        }

        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');

        return ($r * 299 + $g * 587 + $b * 114) / 1000 >= 128;
    }

    /**
     * Accent colors of the selected theme preset.
     *
     * @return array{label: string, from: string, to: string}
     */
    public function themeAccent(): array
    {
        return config('nexo.themes.'.$this->theme, config('nexo.themes.default'));
    }
}
