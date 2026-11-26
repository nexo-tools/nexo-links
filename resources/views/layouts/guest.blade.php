{{-- Auth shell: the canonical header and footer around the family auth card,
     which renders the page title as its <h1>. Chrome v2: the same header as
     every other layout (partials.header), so a signed-in person still sees
     their account here, and «Iniciar sesión» / the phone sheet for a guest. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['title' => $title ?? null])
    </head>
    <body class="flex min-h-screen flex-col bg-bg font-sans text-ink antialiased">
        <a href="#contenido" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded focus:bg-surface focus:px-4 focus:py-2 focus:text-link">
            {{ __('Skip to content') }}
        </a>

        @include('partials.header')

        <main id="contenido" class="flex flex-1 flex-col items-center justify-center px-4 py-10">
            <x-nexo-auth-card :title="$title">
                {{ $slot }}
            </x-nexo-auth-card>
        </main>

        <x-nexo-footer />
    </body>
</html>
