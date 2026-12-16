{{--
    Shell for /admin pages: dark top bar, section navigation (a sidebar on large screens,
    a row of tabs on phones and tablets) and flash messages. No storefront footer or pop-up.
    <x-layouts.admin title="Products"> … </x-layouts.admin>
--}}
@props([
    'title',
])

@php
    $sections = [
        ['label' => 'Products', 'icon' => 'cube', 'url' => route('admin.products.index'), 'active' => request()->routeIs('admin.products.*') && ! request()->routeIs('admin.products.stock.*')],
        ['label' => 'Stock', 'icon' => 'chart', 'url' => route('admin.stock.index'), 'active' => request()->routeIs('admin.stock.*')],
        ['label' => 'Categories', 'icon' => 'grid', 'url' => route('admin.categories.index'), 'active' => request()->routeIs('admin.categories.*')],
        ['label' => 'Promotions', 'icon' => 'gift', 'url' => route('admin.promotions.index'), 'active' => request()->routeIs('admin.promotions.*')],
        ['label' => 'Delivery & gifts', 'icon' => 'truck', 'url' => route('admin.delivery.index'), 'active' => request()->routeIs('admin.delivery.*')],
        ['label' => 'Home page', 'icon' => 'image', 'url' => route('admin.home.edit'), 'active' => request()->routeIs('admin.home.*')],
        ['label' => 'Pop-up & banner', 'icon' => 'sparkles', 'url' => route('admin.site-message.edit'), 'active' => request()->routeIs('admin.site-message.*')],
        ['label' => 'Orders', 'icon' => 'bag', 'url' => route('admin.orders.index'), 'active' => request()->routeIs('admin.orders.*')],
        ['label' => 'Team', 'icon' => 'user', 'url' => route('admin.team.index'), 'active' => request()->routeIs('admin.team.*')],
    ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">

        <title>{{ $title }} · Admin · {{ config('app.name') }}</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen flex-col bg-surface">
        <header class="bg-ink text-white">
            <div class="container-page flex h-14 items-center justify-between gap-4">
                <a href="{{ route('admin.home') }}" class="flex items-baseline gap-3">
                    <span class="font-display text-lg font-semibold tracking-[0.18em] uppercase sm:text-xl sm:tracking-[0.22em]">{{ config('app.name') }}</span>
                    <span class="eyebrow text-accent-bright">Admin</span>
                </a>

                <div class="flex shrink-0 items-center gap-4 text-sm whitespace-nowrap text-white/75 sm:gap-5">
                    <a href="{{ route('home') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 transition-colors hover:text-white">
                        View store <x-icon name="external" class="hidden size-4 sm:block" />
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="transition-colors hover:text-white">Sign out</button>
                    </form>
                </div>
            </div>
        </header>

        <div class="container-page grid grow grid-cols-[minmax(0,1fr)] gap-6 py-6 lg:grid-cols-[12rem_minmax(0,1fr)] lg:gap-10 lg:py-10">
            <nav aria-label="Admin sections" class="min-w-0">
                <ul class="no-scrollbar -mx-4 flex gap-1 overflow-x-auto px-4 md:-mx-6 md:px-6 lg:mx-0 lg:flex-col lg:px-0">
                    @foreach ($sections as $section)
                        <li class="shrink-0">
                            <a
                                href="{{ $section['url'] }}"
                                @class([
                                    'flex items-center gap-2.5 rounded-control px-3 py-2.5 text-sm font-medium transition-colors',
                                    'bg-canvas text-ink shadow-card' => $section['active'],
                                    'text-muted hover:bg-canvas hover:text-ink' => ! $section['active'],
                                ])
                                @if ($section['active']) aria-current="page"@endif
                            >
                                <x-icon :name="$section['icon']" class="size-5 text-accent" />
                                {{ $section['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <main id="main" class="flex min-w-0 flex-col gap-6">
                <x-admin.flash />

                {{ $slot }}
            </main>
        </div>
    </body>
</html>
