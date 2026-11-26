{{-- A plain page with the Nexo Links chrome and nothing else around the
     content: the session screens of the sso-client template (signed-out,
     «¿Primera vez en Nexo Links?», «¿Unir esta cuenta a Nexo ID?») bring their
     own auth card, so they cannot use the guest layout (it wraps one).

       <x-chrome-layout :title="$heading" :noindex="true">…</x-chrome-layout> --}}
@props(['title' => null, 'noindex' => false])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['title' => $title, 'noindex' => $noindex])
    </head>
    <body class="flex min-h-screen flex-col bg-bg font-sans text-ink antialiased">
        <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:m-2 focus:rounded-md focus:bg-surface focus:px-4 focus:py-2 focus:text-sm focus:shadow-lg">
            {{ __('Skip to content') }}
        </a>

        @include('partials.header')

        <main id="main" class="flex flex-1 flex-col">
            {{ $slot }}
        </main>

        <x-nexo-footer />
    </body>
</html>
