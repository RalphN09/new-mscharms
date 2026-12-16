@php
    use App\Support\Money;

    /**
     * @var \App\Models\Order $order
     * @var string|null $estimate
     */
    $steps = [
        ['icon' => 'user', 'title' => 'We confirm your order', 'text' => 'We’ll call or WhatsApp you on '.$order->displayPhone().' to confirm the details.'],
        ['icon' => 'truck', 'title' => 'We deliver', 'text' => 'Your order arrives '.($estimate ? 'in '.Str::lcfirst($estimate) : 'soon').' after we confirm it.'],
        ['icon' => 'bag', 'title' => 'You pay on delivery', 'text' => 'Pay '.Money::format($order->total).' in cash (US dollars) to the courier.'],
    ];
@endphp

<x-layouts.storefront title="Thank you for your order">
    <div class="container-page pt-10 pb-14 lg:pt-14 lg:pb-20">
        <div class="mx-auto flex max-w-3xl flex-col gap-10">
            <header class="flex flex-col items-center gap-3 text-center">
                <span class="grid size-14 place-items-center rounded-full bg-cream text-accent"><x-icon name="check" class="size-7" /></span>
                <p class="eyebrow text-accent">Order {{ $order->reference }}</p>
                <h1 class="font-display text-h1 font-medium text-balance">Thank you, {{ Str::before($order->customer_name, ' ') }}</h1>
                <p class="max-w-xl text-muted">
                    Your order is placed.
                    @if ($order->email)
                        A confirmation is on its way to {{ $order->email }}.
                    @endif
                </p>
            </header>

            <section aria-labelledby="next-title" class="flex flex-col gap-5">
                <h2 id="next-title" class="eyebrow">What happens next</h2>
                <ol class="grid gap-4 md:grid-cols-3">
                    @foreach ($steps as $step)
                        <li class="flex flex-col gap-2 bg-cream p-5">
                            <x-icon :name="$step['icon']" class="size-6 text-accent" />
                            <span class="font-medium">{{ $step['title'] }}</span>
                            <span class="text-sm text-muted">{{ $step['text'] }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>

            <div class="grid gap-8 border-t border-line pt-8 md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
                <section aria-labelledby="address-title" class="flex flex-col gap-3">
                    <h2 id="address-title" class="eyebrow">Delivering to</h2>
                    <address class="text-sm leading-relaxed not-italic">
                        <span class="font-medium">{{ $order->customer_name }}</span><br>
                        @foreach ($order->addressLines() as $line)
                            {{ $line }}<br>
                        @endforeach
                        {{ $order->displayPhone() }}
                    </address>
                    @if ($order->delivery_notes)
                        <p class="text-sm text-muted">Note: {{ $order->delivery_notes }}</p>
                    @endif
                </section>

                <section aria-labelledby="summary-title" class="flex flex-col gap-3">
                    <h2 id="summary-title" class="eyebrow">Your order</h2>
                    <ul class="flex flex-col gap-2 text-sm">
                        @foreach ($order->items as $item)
                            <li class="flex justify-between gap-4">
                                <span class="flex flex-col">
                                    <span>{{ $item->product_name }}@if ($item->size) <span class="text-muted">· US {{ $item->size }}</span>@endif <span class="text-muted">× {{ $item->quantity }}</span></span>
                                    @if ($item->gift_wrap)
                                        <span class="text-xs text-accent">Gift wrapped{{ $item->gift_note ? ' · “'.$item->gift_note.'”' : '' }}</span>
                                    @endif
                                </span>
                                <span class="tabular-nums">{{ Money::format($item->line_total) }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <dl class="flex flex-col gap-2 border-t border-line pt-3 text-sm">
                        <div class="flex justify-between gap-4">
                            <dt class="text-muted">Subtotal</dt>
                            <dd class="tabular-nums">{{ Money::format($order->subtotal) }}</dd>
                        </div>
                        @if ($order->discount > 0)
                            <div class="flex justify-between gap-4">
                                <dt class="text-muted">Discount @if ($order->promo_code)({{ $order->promo_code }})@endif</dt>
                                <dd class="text-sale tabular-nums">−{{ Money::format($order->discount) }}</dd>
                            </div>
                        @endif
                        @if ($order->items->contains('gift_wrap', true))
                            <div class="flex justify-between gap-4">
                                <dt class="text-muted">Gift wrapping</dt>
                                <dd class="tabular-nums">{{ $order->gift_wrap_fee === 0 ? 'Free' : Money::format($order->gift_wrap_fee) }}</dd>
                            </div>
                        @endif
                        <div class="flex justify-between gap-4">
                            <dt class="text-muted">Delivery</dt>
                            <dd class="tabular-nums">{{ $order->delivery_fee === 0 ? 'Free' : Money::format($order->delivery_fee) }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 border-t border-line pt-2">
                            <dt class="font-semibold">To pay on delivery</dt>
                            <dd class="font-semibold tabular-nums">{{ Money::format($order->total) }}</dd>
                        </div>
                    </dl>
                </section>
            </div>

            <div class="flex flex-wrap items-center justify-center gap-4">
                <a href="{{ route('new-arrivals') }}" class="btn btn-primary">Continue shopping</a>
                @auth
                    <a href="{{ route('account') }}" class="btn btn-outline">View your orders</a>
                @else
                    <a href="{{ route('register') }}" class="btn btn-outline">Create an account</a>
                @endauth
            </div>
        </div>
    </div>
</x-layouts.storefront>
