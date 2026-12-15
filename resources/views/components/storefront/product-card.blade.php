{{--
    Product tile for listing grids.
    <x-storefront.product-card :product="$product" />
--}}
@use('App\Enums\StockStatus')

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
            'badge-muted' => $badge === 'Sold out',
        ])>{{ $badge }}</span>
    @endif

    <x-storefront.favourite-button :product="$product" class="absolute top-2 right-2 size-9 rounded-full bg-canvas/90" icon-class="size-4.5" />

    @if ($product->collection)
        <p class="product-card-meta">{{ $product->collection }}</p>
    @endif

    <h3 class="product-card-title">
        <a href="{{ $url }}">{{ $product->name }}</a>
    </h3>

    <x-storefront.price :amount="$product->price" :compare-at="$product->compare_at_price" :class="Arr::toCssClasses(['text-sm', 'text-muted' => $isSoldOut])" />

    @if ($product->stock_status === StockStatus::LowStock)
        <x-storefront.stock-status :status="$product->stock_status" :quantity="$product->stock_quantity" class="mt-1" />
    @endif
</article>
