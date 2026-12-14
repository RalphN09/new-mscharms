{{--
    Price with optional compare-at (original) price.
    <x-storefront.price :amount="640" :compare-at="780" class="text-sm" />
--}}
@props([
    'amount',
    'compareAt' => null,
])

@php
    $format = fn (int $value): string => Number::currency($value, in: 'USD', precision: 0);
@endphp

<p {{ $attributes->class('price') }}>
    @if ($compareAt)
        <span class="sr-only">Sale price</span>
        <span class="price-sale">{{ $format($amount) }}</span>
        <span class="sr-only">Original price</span>
        <del>{{ $format($compareAt) }}</del>
    @else
        {{ $format($amount) }}
    @endif
</p>
