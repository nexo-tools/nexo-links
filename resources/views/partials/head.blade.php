{{-- The <head> of every page with the Nexo Links chrome (panel, auth, the
     signed-out screens). Pages that own their SEO head (landing, help, legal,
     errors) pass ['seo' => true] and print <x-nexo-seo> themselves.

       @include('partials.head', ['title' => __('Design')])        «Diseño — Nexo Links»
       @include('partials.head', ['title' => $t, 'noindex' => true])

     Titles follow the family format «<Página> — Nexo Links» (STANDARD
     «Títulos», PageTitleTest): the brand is the registry name, never APP_NAME. --}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">

@unless ($seo ?? false)
    <title>{{ \App\Support\NexoChrome::pageTitle($title ?? null) }}</title>
@endunless

@if ($noindex ?? false)
    <meta name="robots" content="noindex">
@endif

@include('partials.brand-head')

@include('partials.beacon')

@vite(['resources/css/app.css', 'resources/js/app.js'])
