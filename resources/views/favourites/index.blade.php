@php
    /** @var \Illuminate\Support\Collection<int, \App\Models\Product> $products */
    $pieces = $products->count();
@endphp

<x-layouts.storefront title="Your favourites" description="The pieces you have saved while browsing.">
    <div class="container-page pt-4 pb-14 lg:pt-6 lg:pb-20">
        <nav aria-label="Breadcrumb" class="mb-8 lg:mb-12">
            <ol class="breadcrumb">
                <li><a href="{{ route('home') }}">Home</a></li>
                <li aria-current="page" class="text-ink">Favourites</li>
            </ol>
        </nav>

        <header class="mb-10 flex flex-col items-center gap-3 text-center lg:mb-14">
            <p class="eyebrow text-accent">{{ $pieces }} {{ Str::plural('piece', $pieces) }} saved</p>
            <h1 class="display-title">Your favourites</h1>
            @if ($pieces > 0)
                <p class="max-w-xl text-muted">The pieces you have saved while browsing. Tap a heart to remove a piece, and tap it again to keep it.</p>
            @endif
        </header>

        @if ($pieces > 0)
            <section aria-labelledby="favourites-grid-title">
                <h2 id="favourites-grid-title" class="sr-only">Saved pieces</h2>

                {{-- A piece un-hearted here fades instead of vanishing, so it can be saved again straight away. --}}
                <div class="product-grid [&_.product-card:has([aria-pressed=false])]:opacity-50 [&_.product-card]:transition-opacity">
                    @foreach ($products as $product)
                        <x-storefront.product-card :product="$product" />
                    @endforeach
                </div>
            </section>
        @else
            <div class="flex flex-col items-center gap-5 border-y border-line py-16 text-center">
                <x-icon name="heart" class="size-8 text-accent" />
                <h2 class="font-display text-h2 font-medium">No favourites yet</h2>
                <p class="max-w-md text-muted">Tap the heart on any piece to save it here, then come back to compare and decide.</p>
                <div class="flex flex-wrap justify-center gap-3">
                    <a href="{{ route('new-arrivals') }}" class="btn btn-primary">Shop new arrivals</a>
                    <a href="{{ route('collections') }}" class="btn btn-outline">Browse collections</a>
                </div>
            </div>
        @endif
    </div>
</x-layouts.storefront>
