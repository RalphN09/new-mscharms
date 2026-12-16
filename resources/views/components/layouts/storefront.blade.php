@props([
    'title' => null,
    'description' => 'Fine jewelry in gold, diamonds and pearls, designed to be worn every day and kept for a lifetime.',
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="{{ $description }}">

        <title>{{ $title ? $title.' · '.config('app.name') : config('app.name') }}</title>

        <link rel="preconnect" href="https://images.unsplash.com">

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen flex-col">
        <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:bg-canvas focus:px-4 focus:py-2">
            Skip to content
        </a>

        <x-storefront.header />

        <main id="main" class="grow">
            {{ $slot }}
        </main>

        <x-storefront.footer />

        {{-- The admin's message comes first; the welcome code (just signed up) beats both. --}}
        @php
            $siteMessage = session()->has(\App\Listeners\IssueWelcomeCode::FLASH_KEY)
                ? null
                : app(\App\Support\SiteMessage::class)->current(request()->route()?->getName());
        @endphp
        @if ($siteMessage)
            <x-storefront.site-message :message="$siteMessage" />
        @endif

        <x-storefront.promo-popup />
    </body>
</html>
