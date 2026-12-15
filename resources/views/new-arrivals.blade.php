@php
    /** @var \Illuminate\Pagination\Paginator $products */
@endphp

<x-layouts.storefront
    title="New arrivals"
    description="The latest fine jewelry from our atelier: new rings, necklaces, earrings and bracelets in gold, diamonds and pearls."
>
    <div class="container-page pt-4 pb-14 lg:pt-6 lg:pb-20">
        <nav aria-label="Breadcrumb" class="mb-8 lg:mb-12">
            <ol class="breadcrumb">
                <li><a href="{{ route('home') }}">Home</a></li>
                <li aria-current="page" class="text-ink">New arrivals</li>
            </ol>
        </nav>

        <header class="mb-10 flex flex-col items-center gap-3 text-center lg:mb-14">
            <p class="eyebrow text-accent">Just in</p>
            <h1 class="display-title">New arrivals</h1>
            <p class="max-w-xl text-muted">
                Fresh from the atelier: the latest pieces, newest first. Start a stack, finish a look or find the gift.
            </p>
        </header>

        @if ($products->isNotEmpty())
            <section aria-labelledby="new-arrivals-grid-title" class="flex flex-col gap-10">
                <h2 id="new-arrivals-grid-title" class="sr-only">Latest pieces</h2>

                <div class="product-grid">
                    @foreach ($products as $product)
                        <x-storefront.product-card :product="$product" />
                    @endforeach
                </div>

                <x-storefront.pagination :paginator="$products" />
            </section>
        @else
            <div class="flex flex-col items-center gap-5 border-y border-line py-16 text-center">
                <h2 class="font-display text-h2 font-medium">New pieces are on their way</h2>
                <p class="max-w-md text-muted">Nothing new just yet. In the meantime, explore our signature collections.</p>
                <a href="{{ route('home') }}" class="btn btn-primary">Back to the boutique</a>
            </div>
        @endif
    </div>
</x-layouts.storefront>
