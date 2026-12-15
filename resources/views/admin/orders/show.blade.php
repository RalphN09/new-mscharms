@php
    use App\Support\Money;

    /** @var \App\Models\Order $order */
    $status = $order->status();
    $timeline = array_filter([
        'Placed' => $order->placed_at,
        'Paid' => $order->paid_at,
        'Shipped' => $order->shipped_at,
        'Delivered' => $order->delivered_at,
        'Cancelled' => $order->cancelled_at,
    ]);
@endphp

<x-layouts.admin :title="'Order '.$order->reference">
    <nav aria-label="Breadcrumb">
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.orders.index') }}">Orders</a></li>
            <li aria-current="page" class="text-ink">{{ $order->reference }}</li>
        </ol>
    </nav>

    <x-admin.page-header :title="'Order '.$order->reference" :intro="'Placed '.$order->placed_at->format('F j, Y \a\t g:i A').' · '.$status->label()" />

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <section class="border border-line bg-canvas" aria-labelledby="items-title">
            <h2 id="items-title" class="eyebrow border-b border-line px-4 py-3">Pieces</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Piece</th>
                        <th scope="col" class="text-right">Price</th>
                        <th scope="col" class="text-right">Qty</th>
                        <th scope="col" class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order->items as $item)
                        <tr>
                            <td data-primary>
                                <span class="flex flex-col">
                                    <span class="font-medium">{{ $item->product_name }}</span>
                                    <span class="text-xs text-muted">{{ $item->sku }}@if ($item->size) · Size {{ $item->size }}@endif</span>
                                </span>
                            </td>
                            <td data-label="Price" class="text-right tabular-nums">{{ Money::format($item->unit_price) }}</td>
                            <td data-label="Qty" class="text-right tabular-nums">{{ $item->quantity }}</td>
                            <td data-label="Total" class="text-right font-semibold tabular-nums">{{ Money::format($item->line_total) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <dl class="grid grid-cols-[1fr_auto] gap-x-6 gap-y-2 border-t border-line px-4 py-4 text-sm">
                <dt class="text-muted">Subtotal</dt>
                <dd class="text-right tabular-nums">{{ Money::format($order->subtotal) }}</dd>
                @if ($order->discount > 0)
                    <dt class="text-muted">Discount @if ($order->promo_code)({{ $order->promo_code }})@endif</dt>
                    <dd class="text-right text-sale tabular-nums">−{{ Money::format($order->discount) }}</dd>
                @endif
                <dt class="font-semibold">Total</dt>
                <dd class="text-right font-semibold tabular-nums">{{ Money::format($order->total) }}</dd>
            </dl>
        </section>

        <div class="flex flex-col gap-6">
            <section class="flex flex-col gap-3 border border-line bg-canvas p-4" aria-labelledby="customer-title">
                <h2 id="customer-title" class="eyebrow">Customer</h2>
                <p class="text-sm">
                    {{ $order->customer_name }}<br>
                    <a href="mailto:{{ $order->email }}" class="link-underline break-all">{{ $order->email }}</a>
                </p>
                <p class="text-xs text-muted">{{ $order->user ? 'Has an account' : 'Checked out as a guest' }}</p>
            </section>

            <section class="flex flex-col gap-3 border border-line bg-canvas p-4" aria-labelledby="timeline-title">
                <h2 id="timeline-title" class="eyebrow">Progress</h2>
                <ol class="flex flex-col gap-2 text-sm">
                    @foreach ($timeline as $label => $date)
                        <li class="flex justify-between gap-4">
                            <span>{{ $label }}</span>
                            <span class="text-muted">{{ $date->format('M j, g:i A') }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>
    </div>
</x-layouts.admin>
