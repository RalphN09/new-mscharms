@php
    /**
     * @var \Illuminate\Support\Collection<string, array{key: string, product: \App\Models\Product, size: ?string, quantity: int, maxQuantity: int}> $lines
     * @var int $subtotal
     * @var \App\Support\Promotions\BagDiscount $discount
     * @var int $total
     * @var int $itemCount
     * @var string|null $promoCode
     * @var int $giftWrapFee
     * @var array{fee: int}|null $giftWrapping  null when gift wrapping is not offered
     */
    $applied = $discount->applied;
    $appliedCode = $applied?->code();
@endphp

<x-layouts.storefront title="Your bag">
    <div class="container-page pt-4 pb-14 lg:pt-6 lg:pb-20">
        <nav aria-label="Breadcrumb" class="mb-8 lg:mb-12">
            <ol class="breadcrumb">
                <li><a href="{{ route('home') }}">Home</a></li>
                <li aria-current="page" class="text-ink">Your bag</li>
            </ol>
        </nav>

        <header class="mb-8 flex flex-col gap-2 lg:mb-10">
            <h1 class="font-display text-h1 font-medium">Your bag</h1>
            @if ($lines->isNotEmpty())
                <p class="text-muted">{{ $itemCount }} {{ Str::plural('piece', $itemCount) }}</p>
            @endif
        </header>

        @foreach (array_filter(['status' => session('status'), 'notice' => session('notice'), 'promo_notice' => session('promo_notice')]) as $key => $message)
            @php
                $type = $key === 'status' ? 'status' : 'notice';
            @endphp
            <p
                @class([
                    'mb-8 flex items-center gap-3 border px-4 py-3 text-sm',
                    'border-line bg-surface' => $type === 'status',
                    'border-accent-bright bg-cream' => $type === 'notice',
                ])
                role="status"
            >
                <x-icon :name="$type === 'status' ? 'check' : 'sparkles'" @class(['size-5', 'text-success' => $type === 'status', 'text-accent' => $type === 'notice']) />
                {{ $message }}
            </p>
        @endforeach

        @if ($lines->isNotEmpty())
            <div class="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:gap-12 xl:gap-16">
                {{-- Bag lines --}}
                <section class="min-w-0 lg:col-span-8" aria-labelledby="bag-items-title">
                    <h2 id="bag-items-title" class="sr-only">Pieces in your bag</h2>

                    <ul class="divide-y divide-line border-y border-line">
                        @foreach ($lines as $line)
                            @php
                                /** @var \App\Models\Product $product */
                                $product = $line['product'];
                                $url = route('products.show', $product);
                            @endphp

                            <li class="flex gap-4 py-6 md:gap-6">
                                <a href="{{ $url }}" class="block w-24 shrink-0 md:w-32" tabindex="-1" aria-hidden="true">
                                    <div class="aspect-product overflow-hidden bg-surface">
                                        <x-storefront.image :photo="$product->images[0]" sizes="(min-width: 768px) 8rem, 6rem" :widths="[200, 300, 400]" class="size-full" />
                                    </div>
                                </a>

                                <div class="flex min-w-0 grow flex-col gap-4 md:flex-row md:justify-between md:gap-6">
                                    <div class="flex flex-col gap-1.5">
                                        @if ($product->collection)
                                            <p class="product-card-meta">{{ $product->collection }}</p>
                                        @endif
                                        <h3 class="product-card-title"><a href="{{ $url }}">{{ $product->name }}</a></h3>
                                        @if ($line['size'])
                                            <p class="text-sm text-muted">Size: US {{ $line['size'] }}</p>
                                        @endif
                                        <x-storefront.price :amount="$product->price" :compare-at="$product->compare_at_price" class="text-sm" />
                                        @if ($product->stock_status === \App\Enums\StockStatus::LowStock)
                                            <x-storefront.stock-status :status="$product->stock_status" :quantity="$product->stock_quantity" class="mt-1" />
                                        @endif

                                        @if ($giftWrapping)
                                            {{-- Gift wrapping: ticking submits at once; the note is saved with its own button. --}}
                                            <div class="mt-3 flex flex-col gap-3">
                                                <form method="POST" action="{{ route('cart.items.gift.update', $line['key']) }}" class="flex items-center gap-3" data-auto-submit>
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="gift_wrap" value="0">
                                                    <label class="flex cursor-pointer items-center gap-2.5 text-sm">
                                                        <input type="checkbox" name="gift_wrap" value="1" class="size-4 accent-primary" @checked($line['giftWrap'])>
                                                        <x-icon name="gift" class="size-5 text-accent" />
                                                        <span>
                                                            Gift wrap {{ $line['quantity'] > 1 ? 'these pieces' : 'this piece' }}
                                                            <span class="text-muted">({{ $giftWrapping['fee'] === 0 ? 'free' : \App\Support\Money::format($giftWrapping['fee']).($line['quantity'] > 1 ? ' each' : '') }})</span>
                                                        </span>
                                                    </label>
                                                    <button type="submit" class="link-underline text-xs" data-auto-submit-button>Update</button>
                                                </form>

                                                @if ($line['giftWrap'])
                                                    <form method="POST" action="{{ route('cart.items.gift.update', $line['key']) }}" class="flex max-w-md flex-col gap-2">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="gift_wrap" value="1">
                                                        <label for="gift-note-{{ $line['key'] }}" class="text-xs text-muted">Card note (optional), written by hand and tucked in the box</label>
                                                        <div class="flex gap-2">
                                                            <input
                                                                id="gift-note-{{ $line['key'] }}"
                                                                name="gift_note"
                                                                type="text"
                                                                value="{{ $line['key'] === old('gift_line') ? old('gift_note') : $line['giftNote'] }}"
                                                                maxlength="{{ \App\Support\GiftWrapping::NOTE_MAX_LENGTH }}"
                                                                placeholder="e.g. Happy birthday, love Maya"
                                                                class="field min-h-10 py-1.5 text-sm"
                                                            >
                                                            <input type="hidden" name="gift_line" value="{{ $line['key'] }}">
                                                            <button type="submit" class="btn btn-outline btn-sm shrink-0">Save note</button>
                                                        </div>
                                                        @if ($line['key'] === old('gift_line'))
                                                            @error('gift_note')
                                                                <p class="field-error mt-0">{{ $message }}</p>
                                                            @enderror
                                                        @endif
                                                    </form>
                                                @endif
                                            </div>
                                        @endif
                                    </div>

                                    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3 md:flex-col md:flex-nowrap md:items-end">
                                        <div class="flex items-center gap-4">
                                            <form method="POST" action="{{ route('cart.items.update', $line['key']) }}" class="flex items-center gap-2" data-auto-submit>
                                                @csrf
                                                @method('PATCH')
                                                <label for="quantity-{{ $line['key'] }}" class="sr-only">Quantity for {{ $product->name }}</label>
                                                <select id="quantity-{{ $line['key'] }}" name="quantity" class="field min-h-10 w-16 py-1.5">
                                                    @foreach (range(1, $line['maxQuantity']) as $quantity)
                                                        <option value="{{ $quantity }}" @selected($quantity === $line['quantity'])>{{ $quantity }}</option>
                                                    @endforeach
                                                </select>
                                                <button type="submit" class="link-underline text-xs" data-auto-submit-button>Update</button>
                                            </form>

                                            <form method="POST" action="{{ route('cart.items.destroy', $line['key']) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="flex items-center gap-1 text-xs text-muted transition-colors hover:text-accent">
                                                    <x-icon name="close" class="size-4" />
                                                    Remove<span class="sr-only"> {{ $product->name }}</span>
                                                </button>
                                            </form>
                                        </div>

                                        <div class="text-right">
                                            <span class="sr-only">Line total</span>
                                            <x-storefront.price :amount="$product->price * $line['quantity']" class="text-base" />
                                        </div>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    <a href="{{ route('new-arrivals') }}" class="link-underline mt-6 inline-block text-sm font-medium">Continue shopping</a>
                </section>

                {{-- Order summary --}}
                <aside class="lg:col-span-4" aria-labelledby="summary-title">
                    <div class="flex flex-col gap-6 bg-cream p-6 md:p-8 lg:sticky lg:top-36">
                        <h2 id="summary-title" class="eyebrow">Order summary</h2>

                        <dl class="flex flex-col gap-3 text-sm">
                            <div class="flex items-baseline justify-between gap-4">
                                <dt class="text-muted">Subtotal</dt>
                                <dd><x-storefront.price :amount="$subtotal" /></dd>
                            </div>
                            @if ($applied)
                                <div class="flex items-baseline justify-between gap-4">
                                    <dt class="text-muted">
                                        {{ $appliedCode ? 'Promo code' : $applied->promotion->name }}
                                        @if ($appliedCode)
                                            <span class="ml-1 text-xs font-semibold tracking-nav text-ink uppercase">{{ $appliedCode }}</span>
                                        @endif
                                    </dt>
                                    <dd class="font-semibold text-sale tabular-nums">−{{ \App\Support\Money::format($applied->discount) }}</dd>
                                </div>
                            @endif
                            <div class="flex items-baseline justify-between gap-4">
                                <dt class="text-muted">Delivery</dt>
                                <dd>{{ $lowestDeliveryFee === null ? 'At checkout' : ($lowestDeliveryFee === 0 ? 'Free' : 'From '.\App\Support\Money::format($lowestDeliveryFee)) }}</dd>
                            </div>
                            @if ($lines->contains('giftWrap', true))
                                <div class="flex items-baseline justify-between gap-4">
                                    <dt class="text-muted">Gift wrapping</dt>
                                    <dd>{{ $giftWrapFee === 0 ? 'Free' : \App\Support\Money::format($giftWrapFee) }}</dd>
                                </div>
                            @endif
                            <div class="mt-2 flex items-baseline justify-between gap-4 border-t border-line-strong pt-4">
                                <dt class="font-semibold">Total</dt>
                                <dd><x-storefront.price :amount="$total" class="text-xl" /></dd>
                            </div>
                        </dl>

                        {{-- Promo code: one per bag. An applied code shows as a removable tag. --}}
                        @if ($appliedCode && $appliedCode === $promoCode)
                            <div class="flex items-center justify-between gap-4 border-t border-line-strong pt-6 text-sm">
                                <p class="flex items-center gap-2">
                                    <x-icon name="check" class="size-5 text-success" />
                                    <span><span class="font-semibold">{{ $appliedCode }}</span> applied</span>
                                </p>
                                <form method="POST" action="{{ route('cart.promo.destroy') }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="link-underline text-sm text-muted">Remove</button>
                                </form>
                            </div>
                        @else
                            <form method="POST" action="{{ route('cart.promo.store') }}" class="flex flex-col gap-2 border-t border-line-strong pt-6">
                                @csrf
                                <label for="promo_code" class="field-label mb-0">Promo code</label>
                                <div class="flex gap-2">
                                    <input
                                        id="promo_code"
                                        name="promo_code"
                                        type="text"
                                        value="{{ old('promo_code') }}"
                                        maxlength="60"
                                        autocomplete="off"
                                        autocapitalize="characters"
                                        spellcheck="false"
                                        placeholder="Enter code"
                                        class="field uppercase placeholder:normal-case"
                                        @error('promo_code') aria-invalid="true" aria-describedby="promo_code-error" @enderror
                                    >
                                    <button type="submit" class="btn btn-outline shrink-0">Apply</button>
                                </div>
                                @error('promo_code')
                                    <p id="promo_code-error" class="field-error mt-0">{{ $message }}</p>
                                @enderror
                            </form>
                        @endif

                        <p class="text-xs text-muted">Delivery anywhere in Lebanon. The fee for your area is added at checkout, and you pay in cash when your order arrives.</p>

                        <a href="{{ route('checkout.show') }}" class="btn btn-primary btn-lg w-full">Proceed to checkout</a>
                    </div>
                </aside>
            </div>
        @else
            <div class="flex flex-col items-center gap-5 border-y border-line py-16 text-center">
                <x-icon name="bag" class="size-8 text-accent" />
                <h2 class="font-display text-h2 font-medium">Your bag is empty</h2>
                <p class="max-w-md text-muted">Find something to love: start with the latest pieces from the atelier.</p>
                <a href="{{ route('new-arrivals') }}" class="btn btn-primary">Shop new arrivals</a>
            </div>
        @endif
    </div>
</x-layouts.storefront>
