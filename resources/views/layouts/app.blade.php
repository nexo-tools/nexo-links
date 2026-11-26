{{-- The owner's panel (dashboard, analytics, design, reports, profile).
     Chrome v2: the canonical header — the same on every layout — with the
     account menu (Tus enlaces · Perfil · Tu cuenta Nexo ID · Centro de ayuda ·
     Cerrar sesión) and, on a phone, ONE button that opens the sheet with
     everything, the Links · Estadísticas · Diseño nav included. Before v2 this
     layout had its own account dropdown with the name as a text button, which
     ran off a 390px screen (H-nexolinks-02), and a second nav row for phones. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['title' => $title ?? null])
    </head>
    <body class="flex min-h-screen flex-col bg-bg font-sans text-ink antialiased">
        <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:m-2 focus:rounded-md focus:bg-surface focus:px-4 focus:py-2 focus:text-sm focus:shadow-lg">
            {{ __('Skip to content') }}
        </a>

        @include('partials.header')

        @isset($header)
            <header class="border-b border-line bg-surface">
                <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                    {{ $header }}
                </div>
            </header>
        @endisset

        {{-- Transition (NEXO_AUTH_MODE): a password session sees the cut-over
             date and «Unir mi cuenta»; any session sees, once, how a link
             ended. Renders nothing otherwise. --}}
        <div class="mx-auto w-full max-w-3xl px-4 sm:px-6 lg:px-8">
            <x-nexo-sso.transition-banner class="mt-4" />
        </div>

        <main id="main" class="flex-1">
            {{ $slot }}
        </main>

        <x-nexo-footer />
    </body>
</html>
