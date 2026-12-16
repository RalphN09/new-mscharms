@php
    use App\Enums\OrderStatus;
    use App\Support\Money;

    /** @var \App\Models\Order $order */
    $status = $order->status();
    $timeline = array_filter([
        'Placed' => $order->placed_at,
        'Confirmed' => $order->confirmed_at,
        'Out for delivery' => $order->shipped_at,
        'Delivered, cash collected' => $order->delivered_at,
        'Cancelled' => $order->cancelled_at,
    ]);

    // The next step for this order, as [status, button label, confirmation question].
    $nextStep = match ($status) {
        OrderStatus::Placed => [OrderStatus::Confirmed, 'Confirm order', null],
        OrderStatus::Confirmed => [OrderStatus::Shipped, 'Mark out for delivery', null],
        OrderStatus::Shipped => [OrderStatus::Delivered, 'Mark delivered & cash collected', 'Mark order '.$order->reference.' as delivered, with '.Money::format($order->total).' collected in cash?'],
        default => null,
    };
@endphp

<x-layouts.admin :title="'Order '.$order->reference">
    <nav aria-label="Breadcrumb">
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.orders.index') }}">Orders</a></li>
            <li aria-current="page" class="text-ink">{{ $order->reference }}</li>
        </ol>
    </nav>

    <x-admin.page-header :title="'Order '.$order->reference" :intro="'Placed '.$order->placed_at->format('F j, Y \a\t g:i A').' · '.$status->label()">
        @if ($nextStep)
            <form method="POST" action="{{ route('admin.orders.status.update', $order) }}" @if ($nextStep[2]) data-confirm="{{ $nextStep[2] }}" @endif>
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="{{ $nextStep[0]->value }}">
                <button type="submit" class="btn btn-primary">{{ $nextStep[1] }}</button>
            </form>
        @endif
        @if ($status->canMoveTo(OrderStatus::Cancelled))
            <form method="POST" action="{{ route('admin.orders.status.update', $order) }}" data-confirm="Cancel order {{ $order->reference }}? Its pieces go back into stock.">
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="{{ OrderStatus::Cancelled->value }}">
                <button type="submit" class="btn btn-outline text-sale">Cancel order</button>
            </form>
        @endif
        @if (in_array($status, [OrderStatus::Delivered, OrderStatus::Cancelled], true))
            <form method="POST" action="{{ route('admin.orders.destroy', $order) }}" data-confirm="Delete order {{ $order->reference }}? It will be removed for good and cannot be brought back.">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline text-sale">
                    <x-icon name="trash" class="size-5" />
                    Delete order
                </button>
            </form>
        @endif
    </x-admin.page-header>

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
                                    @if ($item->gift_wrap)
                                        <span class="mt-1 flex items-center gap-1.5 text-xs font-medium text-accent"><x-icon name="gift" class="size-4" /> Gift wrap</span>
                                        @if ($item->gift_note)
                                            <span class="text-xs">Card: “{{ $item->gift_note }}”</span>
                                        @endif
                                    @endif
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
                @if ($order->items->contains('gift_wrap', true))
                    <dt class="text-muted">Gift wrapping</dt>
                    <dd class="text-right tabular-nums">{{ $order->gift_wrap_fee === 0 ? 'Free' : Money::format($order->gift_wrap_fee) }}</dd>
                @endif
                <dt class="text-muted">Delivery</dt>
                <dd class="text-right tabular-nums">{{ $order->delivery_fee === 0 ? 'Free' : Money::format($order->delivery_fee) }}</dd>
                <dt class="font-semibold">Total <span class="font-normal text-muted">(cash on delivery)</span></dt>
                <dd class="text-right font-semibold tabular-nums">{{ Money::format($order->total) }}</dd>
            </dl>
        </section>

        <div class="flex flex-col gap-6">
            <section class="flex flex-col gap-3 border border-line bg-canvas p-4" aria-labelledby="customer-title">
                <h2 id="customer-title" class="eyebrow">Customer</h2>
                <p class="text-sm">
                    <span class="font-medium">{{ $order->customer_name }}</span>
                    @if ($order->phone)
                        <br><span class="tabular-nums">{{ $order->displayPhone() }}</span>
                    @endif
                    @if ($order->email)
                        <br><a href="mailto:{{ $order->email }}" class="link-underline break-all">{{ $order->email }}</a>
                    @endif
                </p>
                @if ($order->phone)
                    <div class="flex flex-wrap gap-2">
                        <a href="tel:{{ $order->phone }}" class="btn btn-outline btn-sm">Call</a>
                        <a href="{{ $order->whatsappUrl() }}" target="_blank" rel="noopener" class="btn btn-outline btn-sm">WhatsApp <x-icon name="external" class="size-4" /></a>
                    </div>
                @endif
                <p class="text-xs text-muted">{{ $order->user ? 'Has an account' : 'Checked out as a guest' }}</p>
            </section>

            @if ($order->addressLines())
                <section class="flex flex-col gap-3 border border-line bg-canvas p-4" aria-labelledby="address-title">
                    <h2 id="address-title" class="eyebrow">Deliver to</h2>
                    <address class="text-sm leading-relaxed not-italic">
                        @foreach ($order->addressLines() as $line)
                            {{ $line }}<br>
                        @endforeach
                    </address>
                    @if ($order->delivery_notes)
                        <p class="border-t border-line pt-3 text-sm"><span class="text-muted">Note:</span> {{ $order->delivery_notes }}</p>
                    @endif
                    <p class="text-xs text-muted">Payment: cash on delivery, {{ Money::format($order->total) }}</p>
                </section>
            @endif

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
