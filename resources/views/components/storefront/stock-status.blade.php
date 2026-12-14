{{--
    Stock indicator: colored dot + label.
    <x-storefront.stock-status :status="$product->stock_status" :quantity="$product->stock_quantity" />
--}}
@use('App\Enums\StockStatus')

@props([
    'status',
    'quantity' => null,
])

<p {{ $attributes->class([
    'flex items-center gap-2 text-sm font-medium',
    'text-success' => $status === StockStatus::InStock,
    'text-accent' => $status === StockStatus::LowStock,
    'text-muted' => $status === StockStatus::OutOfStock,
]) }}>
    <span @class([
        'size-2 shrink-0 rounded-full',
        'bg-success' => $status === StockStatus::InStock,
        'bg-accent-bright' => $status === StockStatus::LowStock,
        'bg-subtle' => $status === StockStatus::OutOfStock,
    ]) aria-hidden="true"></span>
    {{ $status->label($quantity) }}
</p>
