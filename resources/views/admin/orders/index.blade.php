@php
    use App\Enums\OrderStatus;
    use App\Support\Money;

    /**
     * @var \Illuminate\Pagination\LengthAwarePaginator<int, \App\Models\Order> $orders
     * @var OrderStatus|null $status
     * @var bool $hasAnyOrders
     */
    $badge = fn (OrderStatus $status): string => match ($status) {
        OrderStatus::Placed => 'badge bg-sale',
        OrderStatus::Confirmed => 'badge bg-primary',
        OrderStatus::Shipped => 'badge bg-accent',
        OrderStatus::Delivered => 'badge bg-success',
        OrderStatus::Cancelled => 'badge bg-line text-muted',
    };
@endphp

<x-layouts.admin title="Orders">
    <x-admin.page-header title="Orders" intro="Every order placed in the shop, newest first. All orders are cash on delivery: call or WhatsApp new ones to confirm, then send them out. Delivered and cancelled orders can be deleted to keep this list tidy." />

    @if (! $hasAnyOrders)
        <div class="flex flex-col items-center gap-4 border border-line bg-canvas px-6 py-14 text-center">
            <x-icon name="bag" class="size-8 text-accent" />
            <h2 class="font-display text-h3 font-medium">No orders yet</h2>
            <p class="max-w-md text-sm text-muted">Orders appear here as soon as a shopper checks out.</p>
        </div>
    @else
        <nav aria-label="Filter by status">
            <ul class="flex flex-wrap gap-2 text-sm">
                <li>
                    <a href="{{ route('admin.orders.index') }}" @class(['rounded-control px-3 py-1.5', 'bg-ink text-white' => $status === null, 'bg-canvas text-muted hover:text-ink' => $status !== null]) @if ($status === null) aria-current="page"@endif>All</a>
                </li>
                @foreach (OrderStatus::cases() as $case)
                    <li>
                        <a href="{{ route('admin.orders.index', ['status' => $case->value]) }}" @class(['rounded-control px-3 py-1.5', 'bg-ink text-white' => $status === $case, 'bg-canvas text-muted hover:text-ink' => $status !== $case]) @if ($status === $case) aria-current="page"@endif>{{ $case->label() }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>

        @if ($orders->isEmpty())
            <p class="border border-line bg-canvas px-6 py-10 text-center text-sm text-muted">No orders are {{ Str::lower($status?->label() ?? '') }} right now.</p>
        @else
            <div class="border border-line bg-canvas">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Order</th>
                            <th scope="col">Placed</th>
                            <th scope="col">Customer</th>
                            <th scope="col">Area</th>
                            <th scope="col">Pieces</th>
                            <th scope="col" class="text-right">Total</th>
                            <th scope="col">Status</th>
                            <th scope="col"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            @php
                                $orderStatus = $order->status();
                            @endphp
                            <tr>
                                <td data-primary>
                                    <a href="{{ route('admin.orders.show', $order) }}" class="font-medium tracking-nav hover:text-accent">{{ $order->reference }}</a>
                                </td>
                                <td data-label="Placed" class="whitespace-nowrap">{{ $order->placed_at->format('M j, Y') }}</td>
                                <td data-label="Customer">
                                    <span class="flex flex-col md:items-start">
                                        {{ $order->customer_name }}
                                        <span class="text-xs text-muted tabular-nums">{{ $order->phone ? $order->displayPhone() : $order->email }}</span>
                                    </span>
                                </td>
                                <td data-label="Area">
                                    <span class="flex flex-col md:items-start">
                                        {{ $order->city ?: '—' }}
                                        <span class="text-xs text-muted">{{ $order->governorate?->label() }}</span>
                                    </span>
                                </td>
                                <td data-label="Pieces" class="tabular-nums">{{ $order->items_count }}</td>
                                <td data-label="Total" class="text-right font-semibold tabular-nums">{{ Money::format($order->total) }}</td>
                                <td data-label="Status"><span class="{{ $badge($orderStatus) }}">{{ $orderStatus->label() }}</span></td>
                                <td>
                                    @if (in_array($orderStatus, [OrderStatus::Delivered, OrderStatus::Cancelled], true))
                                        <form method="POST" action="{{ route('admin.orders.destroy', $order) }}" class="flex justify-end" data-confirm="Delete order {{ $order->reference }}? It will be removed for good and cannot be brought back.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline btn-sm text-sale">Delete<span class="sr-only"> order {{ $order->reference }}</span></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <x-storefront.pagination :paginator="$orders" />
        @endif
    @endif
</x-layouts.admin>
