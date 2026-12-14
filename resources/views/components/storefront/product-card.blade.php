{{--
    Product tile for listing grids.
    <x-storefront.product-card :product="$product" />
--}}
@props(['product'])

@php
    /** @var \App\Models\Product $product */
    $sizes = '(min-width: 1024px) 18rem, (min-width: 768px) 50vw, 50vw';
    $url = route('products.show', $product);
    $isSoldOut = ! $product->stock_status->isPurchasable();
    $badge = $product->badge;
@endphp

<article {{ $attributes->class('product-card') }}>
    <a href="{{ $url }}" class="product-card-media" tabindex="-1" aria-hidden="true">
        <x-storefront.image :photo="$product->images[0]" :sizes="$sizes" :widths="[300, 600, 900]" :class="Arr::toCssClasses(['size-full', 'opacity-70' => $isSoldOut])" />

        @isset($product->images[1])
            <x-storefront.image :photo="$product->images[1]" :sizes="$sizes" :widths="[300, 600, 900]" class="size-full" />
        @endisset
    </a>

    @if ($badge)
        <span @class([
            'badge absolute top-3 left-3',
            'badge-sale' => $badge === 'Sale',
            'badge-soft' => $badge === 'New',
        ])>{{ $badge }}</span>
    @endif

    <button
        type="button"
        class="absolute top-2 right-2 grid size-9 place-items-center rounded-full bg-canvas/90 text-ink transition-colors hover:text-accent"
        aria-label="Add {{ $product->name }} to wishlist"
    >
        <x-icon name="heart" class="size-4.5" />
    </button>

    @if ($product->collection)
        <p class="product-card-meta">{{ $product->collection }}</p>
    @endif

    <h3 class="product-card-title">
        <a href="{{ $url }}">{{ $product->name }}</a>
    </h3>

    <x-storefront.price :amount="$product->price" :compare-at="$product->compare_at_price" :class="Arr::toCssClasses(['text-sm', 'text-muted' => $isSoldOut])" />
</article>
