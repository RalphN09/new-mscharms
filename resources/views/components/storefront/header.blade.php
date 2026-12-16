@php
    $currentCategory = request()->route('category')?->slug;
    $bagCount = (int) collect(session(\App\Http\Controllers\CartController::SESSION_KEY, []))->sum('quantity');
    $favouriteCount = count(session(\App\Http\Controllers\FavouritesController::SESSION_KEY, []));
    $announcement = app(\App\Support\AnnouncementBar::class)->current();

    $navigation = [
        ['label' => 'New In', 'url' => route('new-arrivals'), 'active' => request()->routeIs('new-arrivals')],
        ['label' => 'Rings', 'url' => route('categories.show', 'rings'), 'active' => $currentCategory === 'rings'],
        ['label' => 'Necklaces', 'url' => route('categories.show', 'necklaces'), 'active' => $currentCategory === 'necklaces'],
        ['label' => 'Earrings', 'url' => route('categories.show', 'earrings'), 'active' => $currentCategory === 'earrings'],
        ['label' => 'Bracelets', 'url' => route('categories.show', 'bracelets'), 'active' => $currentCategory === 'bracelets'],
        ['label' => 'Collections', 'url' => route('collections'), 'active' => request()->routeIs('collections')],
        ['label' => 'Gifts', 'url' => route('gifts'), 'active' => request()->routeIs('gifts')],
    ];
@endphp

@if ($announcement)
    <div class="bg-ink text-center text-white" data-announcement-bar>
        <p class="container-page py-2.5 text-xs tracking-nav">
            {{ $announcement['text'] }}
            @if ($announcement['link_label'])
                <a href="{{ \App\Rules\SafeLink::href($announcement['link_url']) }}" class="ml-2 underline underline-offset-4 hover:text-accent-bright">{{ $announcement['link_label'] }}</a>
            @endif
        </p>
    </div>
@endif

<header class="sticky top-0 z-40 border-b border-line bg-canvas/95 backdrop-blur-sm" data-site-header>
    <div class="container-page grid h-16 grid-cols-[1fr_auto_1fr] items-center lg:h-20">
        {{-- Left: menu toggle and search on mobile; empty on desktop but keeps the wordmark centered --}}
        <div class="flex items-center gap-1">
            <button
                type="button"
                class="btn-icon -ml-2.5 grid place-items-center lg:hidden"
                aria-controls="mobile-menu"
                aria-expanded="false"
                data-menu-toggle
            >
                <span class="sr-only">Open menu</span>
                <x-icon name="menu" class="size-6" />
            </button>

            <a href="{{ route('search') }}" class="btn-icon grid place-items-center lg:hidden" aria-label="Search" aria-controls="search-panel" data-search-toggle>
                <x-icon name="search" class="size-5.5" />
            </a>
        </div>

        {{-- Center: wordmark --}}
        <a href="{{ route('home') }}" class="font-display text-2xl font-semibold tracking-[0.22em] uppercase lg:text-3xl">
            {{ config('app.name') }}
        </a>

        {{-- Right: account actions --}}
        <div class="flex items-center justify-end gap-1">
            <a href="{{ route('search') }}" class="btn-icon hidden place-items-center hover:text-accent lg:grid" aria-label="Search" aria-controls="search-panel" data-search-toggle @if (request()->routeIs('search')) aria-current="page"@endif>
                <x-icon name="search" class="size-5.5" />
            </a>
            <a href="{{ route('account') }}" class="btn-icon hidden place-items-center hover:text-accent sm:grid" aria-label="Account" @if (request()->routeIs('account')) aria-current="page"@endif>
                <x-icon name="user" class="size-5.5" />
            </a>
            <a
                href="{{ route('favourites.index') }}"
                class="btn-icon relative grid place-items-center hover:text-accent"
                aria-label="Favourites, {{ $favouriteCount }} {{ Str::plural('piece', $favouriteCount) }}"
                @if (request()->routeIs('favourites.index')) aria-current="page"@endif
                data-favourites-link
            >
                <x-icon name="heart" class="size-5.5" />
                <span @class(['absolute top-1.5 right-1 grid size-4 place-items-center rounded-full bg-accent text-[0.625rem] font-semibold text-white', 'hidden' => $favouriteCount === 0]) aria-hidden="true" data-favourites-count>{{ $favouriteCount }}</span>
            </a>
            <a
                href="{{ route('cart.show') }}"
                class="btn-icon relative -mr-2.5 grid place-items-center hover:text-accent"
                aria-label="Shopping bag, {{ $bagCount }} {{ Str::plural('item', $bagCount) }}"
                @if (request()->routeIs('cart.show')) aria-current="page"@endif
            >
                <x-icon name="bag" class="size-5.5" />
                <span class="absolute top-1.5 right-1 grid size-4 place-items-center rounded-full bg-primary text-[0.625rem] font-semibold text-white" aria-hidden="true">{{ $bagCount }}</span>
            </a>
        </div>
    </div>

    {{-- Desktop navigation --}}
    <nav class="hidden border-t border-line lg:block" aria-label="Primary">
        <ul class="container-page flex h-12 items-center justify-center gap-10">
            @foreach ($navigation as $item)
                <li><a href="{{ $item['url'] }}" class="nav-link" @if ($item['active'] ?? false) aria-current="page"@endif>{{ $item['label'] }}</a></li>
            @endforeach
        </ul>
    </nav>

    {{-- Search bar: drops down under the header when a search icon is pressed (see resources/js/app.js). --}}
    <div id="search-panel" class="absolute inset-x-0 top-full hidden border-b border-line bg-canvas shadow-dropdown" data-search>
        <div class="container-page flex flex-col gap-5 py-6 lg:py-8">
            <form action="{{ route('search') }}" method="GET" role="search" class="flex items-center gap-2 sm:gap-4">
                <label for="header-search" class="sr-only">Search jewelry</label>
                <x-icon name="search" class="hidden size-6 text-muted sm:block" />
                <input
                    id="header-search"
                    type="search"
                    name="q"
                    maxlength="{{ \App\Http\Controllers\SearchController::MAX_QUERY_LENGTH }}"
                    placeholder="Search rings, pearls, diamonds…"
                    autocomplete="off"
                    enterkeyhint="search"
                    class="field-underline font-display text-h3"
                >
                <button type="submit" class="btn btn-primary btn-sm shrink-0">Search</button>
                <button type="button" class="btn-icon -mr-2.5 grid shrink-0 place-items-center hover:text-accent" data-search-close>
                    <span class="sr-only">Close search</span>
                    <x-icon name="close" class="size-6" />
                </button>
            </form>

            <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm sm:pl-10">
                <span class="eyebrow text-muted">Popular</span>
                @foreach (['Diamond', 'Pearl', 'Gold', 'Earrings', 'Bracelet'] as $suggestion)
                    <a href="{{ route('search', ['q' => Str::lower($suggestion)]) }}" class="link-underline">{{ $suggestion }}</a>
                @endforeach
            </div>
        </div>
    </div>
</header>

{{-- Mobile drawer. Kept outside <header>: its backdrop-filter would trap position: fixed. --}}
<div id="mobile-menu" class="fixed inset-0 z-50 hidden lg:hidden" data-menu>
    <div class="absolute inset-0 bg-ink/40" data-menu-close></div>

    <nav class="relative flex h-full w-[85%] max-w-sm flex-col bg-canvas shadow-card" aria-label="Mobile">
        <div class="flex h-16 items-center justify-between border-b border-line px-4">
            <span class="eyebrow">Menu</span>
            <button type="button" class="btn-icon -mr-2.5 grid place-items-center" data-menu-close>
                <span class="sr-only">Close menu</span>
                <x-icon name="close" class="size-6" />
            </button>
        </div>

        <ul class="flex flex-col overflow-y-auto px-4 py-2">
            @foreach ($navigation as $item)
                <li class="border-b border-line">
                    <a href="{{ $item['url'] }}" class="nav-link flex justify-between py-4" @if ($item['active'] ?? false) aria-current="page"@endif>
                        {{ $item['label'] }}
                        <x-icon name="arrow-right" class="size-4 text-muted" />
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="mt-auto flex flex-col gap-3 border-t border-line p-4 text-sm text-muted">
            <a href="{{ route('account') }}" class="flex items-center gap-3"><x-icon name="user" class="size-5" /> Account</a>
            <a href="{{ route('favourites.index') }}" class="flex items-center gap-3"><x-icon name="heart" class="size-5" /> Favourites</a>
        </div>
    </nav>
</div>
