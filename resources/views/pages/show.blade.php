<!DOCTYPE html>
@php
    $accent = $page->themeAccent();
    $accentGradient = "background-image: linear-gradient(135deg, {$accent['from']}, {$accent['to']})";
    $customBg = $page->backgroundCss();
    $lightInk = $customBg !== null && ! $page->hasLightBackground();
@endphp
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    {{-- Deliberate exception to the "one <x-nexo-seo> per head" rule: this head
         is per-page, not per-tool. Title, description and og:image come from the
         owner's profile (their avatar is the OG card), og:type is `profile`
         rather than `website`, and there is no hreflang set because a storefront
         has no translated twin — it renders whatever the owner wrote, in one
         language. The shared component would flatten all of that. --}}
    <title>{{ \App\Support\NexoChrome::pageTitle('@'.$page->username) }}</title>
    <meta name="description" content="{{ $page->bio ?? '@'.$page->username.' links' }}">
    <link rel="canonical" href="{{ route('page.show', $page->username) }}">
    @if ($noindex ?? false)
        {{-- An owner's preview of an unpublished page, or a page that shows
             nothing yet: neither belongs in a search engine. --}}
        <meta name="robots" content="noindex">
    @endif

    <meta property="og:type" content="profile">
    <meta property="og:title" content="{{ \App\Support\NexoChrome::pageTitle('@'.$page->username) }}">
    <meta property="og:description" content="{{ $page->bio ?? '@'.$page->username.' links' }}">
    <meta property="og:url" content="{{ route('page.show', $page->username) }}">
    @if ($page->avatar_path)
        <meta property="og:image" content="{{ url(Storage::url($page->avatar_path)) }}">
    @endif
    <meta name="twitter:card" content="summary">

    @include('partials.brand-head')

    {{-- public.js, not app.js: Alpine and the shared chrome (the footer's
         theme toggle) and nothing of the panel — no editor, no beacon. --}}
    @vite(['resources/css/app.css', 'resources/js/public.js'])
</head>
<body @class([
        'flex min-h-screen flex-col font-sans antialiased',
        'bg-neutral-100 text-neutral-900 dark:bg-neutral-950 dark:text-neutral-50' => $customBg === null,
        'text-neutral-50' => $lightInk,
        'text-neutral-900' => $customBg !== null && ! $lightInk,
    ])
    style="{{ $customBg ?: '' }}">
    @if ($preview ?? false)
        {{-- Only the owner ever gets this render (PublicPageController): the
             page is unpublished, so for everybody else this URL is a 404. Fixed
             neutral colors on purpose — it has to read the same on any
             background the owner picked. --}}
        <div data-preview-notice role="status" class="bg-neutral-900 px-4 py-3 text-center text-sm text-white">
            {{ __('Preview: your page is not published, only you can see it.') }}
            <a href="{{ route('dashboard') }}" class="ms-1 font-semibold underline hover:no-underline">{{ __('Publish it from your dashboard') }}</a>
        </div>
    @endif
    <main class="mx-auto flex w-full max-w-md flex-1 flex-col px-5 pb-8 {{ $page->banner_path ? 'pt-5' : 'pt-14 sm:pt-20' }}">
        <header class="text-center">
            @if ($page->banner_path)
                <img src="{{ Storage::url($page->banner_path) }}" alt=""
                     class="h-32 w-full rounded-3xl object-cover shadow-sm sm:h-40">
                <div class="-mt-12">
            @endif

            {{-- `relative z-10`: the ring is this box's own background, and an
                 unpositioned block paints its background BEFORE inline replaced
                 content — so with a banner the -mt-12 overlap put the cover image
                 on top of the upper half of the ring. Its own stacking context
                 lifts the ring (and the initial placeholder) above the banner. --}}
            <div data-avatar-ring class="relative z-10 mx-auto flex h-24 w-24 items-center justify-center rounded-full p-1" style="{{ $accentGradient }}">
                @if ($page->avatar_path)
                    <img src="{{ Storage::url($page->avatar_path) }}" alt=""
                         class="h-full w-full rounded-full object-cover">
                @else
                    <div @class([
                        'flex h-full w-full items-center justify-center rounded-full text-3xl font-bold uppercase',
                        'bg-neutral-100 dark:bg-neutral-950' => $customBg === null,
                        'bg-neutral-900 text-neutral-50' => $lightInk,
                        'bg-white text-neutral-900' => $customBg !== null && ! $lightInk,
                    ])>
                        {{ mb_substr($page->username, 0, 1) }}
                    </div>
                @endif
            </div>

            @if ($page->banner_path)
                </div>
            @endif

            <h1 class="mt-4 text-2xl font-bold tracking-tight">{{ '@'.$page->username }}</h1>

            @if ($page->bio)
                <p @class([
                    'mx-auto mt-2 max-w-xs text-balance',
                    'text-neutral-600 dark:text-neutral-400' => $customBg === null,
                    'text-white/75' => $lightInk,
                    'text-neutral-700' => $customBg !== null && ! $lightInk,
                ])>{{ $page->bio }}</p>
            @endif
        </header>

        <ul class="mt-10 space-y-4">
            @foreach ($links as $link)
                <li>
                    @if ($link->isUpcoming())
                        <div data-countdown="{{ $link->starts_at->getTimestamp() }}"
                             @class([
                                 'rounded-2xl border border-dashed px-5 py-4 text-center',
                                 'border-neutral-300 bg-white/60 dark:border-neutral-700 dark:bg-neutral-900/60' => $customBg === null,
                                 'border-white/40 bg-white/10' => $lightInk,
                                 'border-neutral-400/60 bg-white/60' => $customBg !== null && ! $lightInk,
                             ])>
                            <p class="font-medium">{{ $link->title }}</p>
                            <p class="mt-1 text-sm tabular-nums opacity-70" aria-live="off">
                                {{ __('starts in') }} <span data-countdown-label>…</span>
                            </p>
                        </div>
                    @elseif ($link->is_highlighted)
                        <a href="{{ route('link.visit', $link) }}" data-highlighted rel="noopener"
                           style="{{ $accentGradient }}"
                           class="group relative block overflow-hidden rounded-2xl px-5 py-4 text-center font-semibold text-white shadow-lg transition duration-200 hover:-translate-y-0.5 hover:shadow-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-white motion-reduce:transition-none">
                            <span class="absolute left-4 top-1/2 -mt-1 h-2 w-2 animate-pulse rounded-full bg-white/90 motion-reduce:animate-none" aria-hidden="true"></span>
                            {{ $link->title }}
                        </a>
                    @else
                        <a href="{{ route('link.visit', $link) }}" rel="noopener"
                           @class([
                               'block rounded-2xl px-5 py-4 text-center font-medium shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 motion-reduce:transition-none',
                               'focus-visible:ring-white' => $lightInk,
                               'focus-visible:ring-neutral-900 dark:focus-visible:ring-neutral-50' => ! $lightInk,
                               'border border-neutral-200 bg-white dark:border-neutral-800 dark:bg-neutral-900 dark:hover:border-neutral-700 hover:border-neutral-300' => $customBg === null,
                               'bg-white text-neutral-900' => $customBg !== null,
                           ])>
                            {{ $link->title }}
                        </a>
                    @endif
                </li>
            @endforeach
        </ul>

        @if ($links->isEmpty())
            <p class="mt-10 text-center opacity-60">{{ __('Nothing here yet.') }}</p>
        @endif

        @if ($page->socialLinks->isNotEmpty())
            <nav class="mt-8 flex flex-wrap justify-center gap-3" aria-label="{{ __('Social profiles') }}">
                @foreach ($page->socialLinks as $social)
                    <a href="{{ $social->url() }}" rel="noopener" target="_blank"
                       aria-label="{{ $social->label() }}" title="{{ $social->label() }}"
                       @class([
                           'flex h-11 w-11 items-center justify-center rounded-full transition hover:-translate-y-0.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 motion-reduce:transition-none',
                           'focus-visible:ring-white' => $lightInk,
                           'focus-visible:ring-neutral-900 dark:focus-visible:ring-neutral-50' => ! $lightInk,
                           'bg-white text-neutral-700 shadow-sm hover:text-neutral-900 dark:bg-neutral-900 dark:text-neutral-300 dark:hover:text-neutral-50' => $customBg === null,
                           'bg-white/15 text-white hover:bg-white/25' => $lightInk,
                           'bg-white text-neutral-700 shadow-sm hover:text-neutral-900' => $customBg !== null && ! $lightInk,
                       ])>
                        <x-dynamic-component :component="'icons.'.$social->platform" class="h-5 w-5" />
                    </a>
                @endforeach
            </nav>
        @endif

        {{-- What a visitor of this page may need from the instance: its
             privacy policy (this page is where the cookieless click measurement
             happens, so its visitors are the people the policy is about), the
             report form, and the operator's attribution. Wraps instead of
             squeezing: each item is whitespace-nowrap so it moves whole to the
             next line, and the gap is the separator. Each link is a 44px target
             (min-h-11) and neutral-600 on the light theme: neutral-500 on
             neutral-100 read 4.35:1, under AA. --}}
        <nav aria-label="{{ __('About this page') }}" @class([
            'mt-auto flex flex-wrap items-center justify-center gap-x-5 pt-10 text-center text-sm',
            'text-neutral-600 dark:text-neutral-400' => $customBg === null,
            'text-white/70' => $lightInk,
            'text-neutral-600' => $customBg !== null && ! $lightInk,
        ])>
            @if (config('nexo.attribution.url'))
                <a href="{{ config('nexo.attribution.url') }}" rel="noopener" class="inline-flex min-h-11 items-center whitespace-nowrap transition hover:opacity-70">
                    {{ config('nexo.attribution.label') }}
                </a>
            @endif
            <a href="{{ route('legal.privacy') }}" class="inline-flex min-h-11 items-center whitespace-nowrap transition hover:opacity-70">
                {{ __('Privacy') }}
            </a>
            <a href="{{ route('report.create', $page->username) }}" rel="nofollow" class="inline-flex min-h-11 items-center whitespace-nowrap transition hover:opacity-70">
                {{ __('Report') }}
            </a>
        </nav>
    </main>

    {{-- D8 (CONTRATO-F3 §5.4): a public page carries no tool header — whoever
         opens it visits a person, not Nexo — only the family's public footer:
         language, theme, «Hecho con Nexo Links» and, for the owner with a
         session, the «Editar» chip. $editUrl is set ONLY on the owner's own
         render, which is never cached (PublicPageController): the cached page
         every visitor shares is rendered without it. data-ink lets the footer
         follow the ink of a background the owner picked. --}}
    <x-nexo-public-footer :edit-url="$editUrl ?? null"
        data-ink="{{ $customBg === null ? 'theme' : ($lightInk ? 'light' : 'dark') }}" />

    @if ($links->contains(fn ($link) => $link->isUpcoming()))
        {{-- STRICT CSP: this inline countdown is allow-listed by its exact sha256
             hash (App\Http\Middleware\SecurityHeaders + public/.htaccess, kept in
             sync) — no 'unsafe-inline'. Recompute the hash if you edit the script
             body below (whitespace included). Current hash:
             sha256-2qwONLNmvHJqxi/leywqDx1vrIZL78PIpOKJlXHdkRM= --}}
        <script>
            document.querySelectorAll('[data-countdown]').forEach((el) => {
                const target = Number(el.dataset.countdown) * 1000;
                const label = el.querySelector('[data-countdown-label]');
                let timer;

                const tick = () => {
                    const seconds = Math.floor((target - Date.now()) / 1000);

                    if (seconds <= 0) {
                        if (timer) clearInterval(timer);
                        window.location.reload();
                        return;
                    }

                    const pad = (n) => String(n).padStart(2, '0');
                    const days = Math.floor(seconds / 86400);
                    label.textContent = (days > 0 ? days + 'd ' : '')
                        + pad(Math.floor((seconds % 86400) / 3600))
                        + ':' + pad(Math.floor((seconds % 3600) / 60))
                        + ':' + pad(seconds % 60);
                };

                tick();
                timer = setInterval(tick, 1000);
            });
        </script>
    @endif
</body>
</html>
