{{--
    Price with optional compare-at (original) price. Amounts are in cents.
    <x-storefront.price :amount="64000" :compare-at="78000" class="text-sm" />
--}}
@props([
    'amount',
    'compareAt' => null,
])

@php
    $format = fn (int $cents): string => Number::currency($cents / 100, in: 'USD', precision: $cents % 100 === 0 ? 0 : 2);
@endphp

<p {{ $attributes->class('price') }}>
    @if ($compareAt && $compareAt > $amount)
        <span class="sr-only">Sale price</span>
        <span class="price-sale">{{ $format($amount) }}</span>
        <span class="sr-only">Original price</span>
        <del>{{ $format($compareAt) }}</del>
    @else
        {{ $format($amount) }}
    @endif
</p>
