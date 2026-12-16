@php
    /**
     * @var \App\Models\User $user
     * @var int $bagCount
     * @var \Illuminate\Support\Collection<int, \App\Models\UserPromotionCode> $offers
     * @var \Illuminate\Database\Eloquent\Collection<int, \App\Models\Order> $orders
     */
    $firstName = Str::before(trim($user->name), ' ');
@endphp

<x-layouts.storefront title="Your account">
    <div class="container-page pt-4 pb-14 lg:pt-6 lg:pb-20">
        <nav aria-label="Breadcrumb" class="mb-8 lg:mb-12">
            <ol class="breadcrumb">
                <li><a href="{{ route('home') }}">Home</a></li>
                <li aria-current="page" class="text-ink">Account</li>
            </ol>
        </nav>

        <header class="mb-10 flex flex-col gap-6 md:flex-row md:items-end md:justify-between lg:mb-14">
            <div class="flex flex-col gap-3">
                <p class="eyebrow text-accent">Your account</p>
                <h1 class="font-display text-h1 font-medium">Welcome back, {{ $firstName }}</h1>
                <p class="text-muted">Your details, orders and bag, all in one place.</p>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline">Sign out</button>
            </form>
        </header>

        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:gap-8">
            {{-- Orders: the most recent ones, each opening its confirmation page --}}
            <section class="flex flex-col gap-5 border border-line p-6 md:col-span-2 md:p-8" aria-labelledby="orders-title">
                <h2 id="orders-title" class="eyebrow">Orders</h2>
                @if ($orders->isEmpty())
                    <div class="flex flex-col items-start gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-center gap-4">
                            <x-icon name="truck" class="size-7 text-accent" />
                            <p class="text-muted">You haven't placed any orders yet.</p>
                        </div>
                        <a href="{{ route('new-arrivals') }}" class="btn btn-secondary">Shop new arrivals</a>
                    </div>
                @else
                    <ul class="divide-y divide-line border-y border-line">
                        @foreach ($orders as $order)
                            <li>
                                <a href="{{ route('checkout.confirmation', $order) }}" class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2 py-4 text-sm transition-colors hover:text-accent">
                                    <span class="flex flex-col">
                                        <span class="font-medium tracking-nav">{{ $order->reference }}</span>
                                        <span class="text-xs text-muted">{{ $order->placed_at->format('F j, Y') }} · {{ $order->items_count }} {{ Str::plural('piece', $order->items_count) }}</span>
                                    </span>
                                    <span class="flex items-center gap-6">
                                        <span class="badge badge-soft">{{ $order->status()->customerLabel() }}</span>
                                        <span class="font-semibold tabular-nums">{{ \App\Support\Money::format($order->total) }}</span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    <p class="text-xs text-muted">All orders are paid in cash on delivery. We call or WhatsApp you to confirm each one.</p>
                @endif
            </section>

            {{-- Personal codes, such as the welcome offer issued at the first sign-in --}}
            @if ($offers->isNotEmpty())
                <section class="flex flex-col gap-5 border border-accent-bright bg-cream p-6 md:col-span-2 md:p-8" aria-labelledby="offers-title">
                    <h2 id="offers-title" class="eyebrow text-accent">Your offers</h2>
                    <ul class="flex flex-col gap-4">
                        @foreach ($offers as $offer)
                            <li class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex items-center gap-4">
                                    <x-icon name="gift" class="size-7 text-accent" />
                                    <div>
                                        <p class="font-medium">{{ $offer->promotion->discountLabel() }} with <span class="font-semibold tracking-nav">{{ $offer->code }}</span></p>
                                        <p class="text-sm text-muted">
                                            Single use, just for you.
                                            @if ($offer->promotion->minimum_subtotal)
                                                On orders of {{ \App\Support\Money::format($offer->promotion->minimum_subtotal) }} or more.
                                            @endif
                                            @if ($offer->promotion->ends_at)
                                                Valid until {{ $offer->promotion->ends_at->format('F j, Y') }}.
                                            @endif
                                        </p>
                                    </div>
                                </div>
                                <form method="POST" action="{{ route('cart.promo.store') }}">
                                    @csrf
                                    <input type="hidden" name="promo_code" value="{{ $offer->code }}">
                                    <button type="submit" class="btn btn-primary">Apply to my bag</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            {{-- Account details --}}
            <section class="flex flex-col gap-5 border border-line p-6 md:p-8" aria-labelledby="details-title">
                <h2 id="details-title" class="eyebrow">Account details</h2>
                <dl class="grid grid-cols-1 gap-y-1 text-sm sm:grid-cols-[auto_1fr] sm:gap-x-8 sm:gap-y-3 [&>dt:not(:first-child)]:mt-3 sm:[&>dt:not(:first-child)]:mt-0">
                    <dt class="text-muted">Name</dt>
                    <dd class="min-w-0 break-words">{{ $user->name }}</dd>

                    <dt class="text-muted">Email</dt>
                    <dd class="min-w-0 break-words">{{ $user->email }}</dd>

                    <dt class="text-muted">Member since</dt>
                    <dd>{{ $user->created_at?->format('F Y') }}</dd>
                </dl>
            </section>

            {{-- Bag --}}
            <section class="flex flex-col gap-5 bg-cream p-6 md:p-8" aria-labelledby="bag-title">
                <h2 id="bag-title" class="eyebrow">Your bag</h2>
                <div class="flex items-center gap-4">
                    <x-icon name="bag" class="size-7 text-accent" />
                    <p>
                        @if ($bagCount > 0)
                            {{ $bagCount }} {{ Str::plural('piece', $bagCount) }} waiting in your bag.
                        @else
                            Your bag is empty.
                        @endif
                    </p>
                </div>
                <div class="mt-auto">
                    @if ($bagCount > 0)
                        <a href="{{ route('cart.show') }}" class="btn btn-primary">View your bag</a>
                    @else
                        <a href="{{ route('new-arrivals') }}" class="link-underline text-sm font-medium">Find something to love</a>
                    @endif
                </div>
            </section>
        </div>
    </div>
</x-layouts.storefront>
