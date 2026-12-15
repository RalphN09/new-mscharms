@php
    $currentCategory = request()->route('category')?->slug;
    $bagCount = (int) collect(session(\App\Http\Controllers\CartController::SESSION_KEY, []))->sum('quantity');

    $navigation = [
        ['label' => 'New In', 'url' => route('new-arrivals'), 'active' => request()->routeIs('new-arrivals')],
        ['label' => 'Rings', 'url' => route('categories.show', 'rings'), 'active' => $currentCategory === 'rings'],
        ['label' => 'Necklaces', 'url' => route('categories.show', 'necklaces'), 'active' => $currentCategory === 'necklaces'],
        ['label' => 'Earrings', 'url' => route('categories.show', 'earrings'), 'active' => $currentCategory === 'earrings'],
        ['label' => 'Bracelets', 'url' => route('categories.show', 'bracelets'), 'active' => $currentCategory === 'bracelets'],
        ['label' => 'Collections', 'url' => '#'],
        ['label' => 'Gifts', 'url' => '#'],
    ];
@endphp

<div class="bg-ink text-center text-white">
    <p class="container-page py-2.5 text-xs tracking-nav">
        Complimentary shipping &amp; gift wrapping on every order
    </p>
</div>

<header class="sticky top-0 z-40 border-b border-line bg-canvas/95 backdrop-blur-sm" data-site-header>
    <div class="container-page grid h-16 grid-cols-[1fr_auto_1fr] items-center lg:h-20">
        {{-- Left: menu toggle on mobile, utility links on desktop --}}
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

            <a href="#" class="btn-icon grid place-items-center lg:hidden" aria-label="Search">
                <x-icon name="search" class="size-5.5" />
            </a>

            <div class="hidden items-center gap-6 text-xs tracking-nav text-muted uppercase lg:flex">
                <a href="#" class="transition-colors hover:text-accent">Boutiques</a>
                <a href="#" class="transition-colors hover:text-accent">Book an appointment</a>
            </div>
        </div>

        {{-- Center: wordmark --}}
        <a href="{{ route('home') }}" class="font-display text-2xl font-semibold tracking-[0.22em] uppercase lg:text-3xl">
            {{ config('app.name') }}
        </a>

        {{-- Right: account actions --}}
        <div class="flex items-center justify-end gap-1">
            <a href="#" class="btn-icon hidden place-items-center hover:text-accent lg:grid" aria-label="Search">
                <x-icon name="search" class="size-5.5" />
            </a>
            <a href="{{ route('account') }}" class="btn-icon hidden place-items-center hover:text-accent sm:grid" aria-label="Account" @if (request()->routeIs('account')) aria-current="page"@endif>
                <x-icon name="user" class="size-5.5" />
            </a>
            <a href="#" class="btn-icon hidden place-items-center hover:text-accent sm:grid" aria-label="Wishlist">
                <x-icon name="heart" class="size-5.5" />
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
            <a href="#" class="flex items-center gap-3"><x-icon name="heart" class="size-5" /> Wishlist</a>
            <a href="#">Boutiques</a>
            <a href="#">Book an appointment</a>
        </div>
    </nav>
</div>
