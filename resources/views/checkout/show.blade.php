@php
    use App\Http\Requests\CheckoutRequest;
    use App\Support\Money;

    /**
     * @var \Illuminate\Support\Collection<string, array{key: string, product: \App\Models\Product, size: ?string, quantity: int, maxQuantity: int}> $lines
     * @var int $subtotal
     * @var \App\Support\Promotions\BagDiscount $discount
     * @var int $giftWrapFee
     * @var \Illuminate\Support\Collection<string, \App\Models\DeliveryZone> $zones
     * @var list<\App\Enums\Governorate> $governorates
     * @var array<string, ?string> $defaults
     */
    $applied = $discount->applied;
    $appliedCode = $applied?->code();
    $afterDiscount = $subtotal - $discount->amount();

    $value = fn (string $field): ?string => old($field, $defaults[$field] ?? null);
    $selectedZone = $zones->get((string) $value('governorate'));
    $deliveryFee = $selectedZone?->feeFor($afterDiscount);

    $zoneData = $zones->map(fn ($zone) => ['fee' => $zone->feeFor($afterDiscount), 'estimate' => $zone->estimate])->all();
    $deliverable = collect($governorates)->filter(fn ($governorate) => $zones->has($governorate->value));
    $section = 'flex flex-col gap-5 border-t border-line pt-8';
@endphp

<x-layouts.storefront title="Checkout">
    <div class="container-page pt-4 pb-14 lg:pt-6 lg:pb-20">
        <nav aria-label="Breadcrumb" class="mb-8 lg:mb-12">
            <ol class="breadcrumb">
                <li><a href="{{ route('home') }}">Home</a></li>
                <li><a href="{{ route('cart.show') }}">Your bag</a></li>
                <li aria-current="page" class="text-ink">Checkout</li>
            </ol>
        </nav>

        <header class="mb-8 flex flex-col gap-2 lg:mb-10">
            <h1 class="font-display text-h1 font-medium">Checkout</h1>
            <p class="text-muted">Delivery inside Lebanon · Cash on delivery</p>
        </header>

        @foreach (array_filter(['notice' => session('notice'), 'promo_notice' => session('promo_notice')]) as $message)
            <p class="mb-8 flex items-center gap-3 border border-accent-bright bg-cream px-4 py-3 text-sm" role="status">
                <x-icon name="sparkles" class="size-5 text-accent" />
                {{ $message }}
            </p>
        @endforeach

        @error('bag')
            <p class="mb-8 flex flex-wrap items-center gap-3 border border-sale bg-canvas px-4 py-3 text-sm text-sale" role="alert">
                <x-icon name="warning" class="size-5" />
                {{ $message }}
                <a href="{{ route('cart.show') }}" class="link-underline text-ink">Go to your bag</a>
            </p>
        @enderror

        @if ($errors->isNotEmpty() && ! $errors->has('bag'))
            <p class="mb-8 flex items-center gap-3 border border-sale bg-canvas px-4 py-3 text-sm text-sale" role="alert">
                <x-icon name="warning" class="size-5" />
                Some details need fixing. They are marked in red below.
            </p>
        @endif

        <div class="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:gap-12 xl:gap-16">
            <form id="checkout-form" method="POST" action="{{ route('checkout.store') }}" class="flex min-w-0 flex-col gap-10 lg:col-span-7" novalidate>
                @csrf

                {{-- Contact --}}
                <section class="{{ $section }} border-t-0 pt-0" aria-labelledby="contact-title">
                    <div class="flex flex-col gap-1">
                        <h2 id="contact-title" class="font-display text-h3 font-medium">Contact</h2>
                        @guest
                            <p class="text-sm text-muted">
                                No account needed.
                                <a href="{{ route('login') }}" class="link-underline">Sign in</a> to use your saved details.
                            </p>
                        @endguest
                    </div>

                    <x-storefront.text-field name="customer_name" label="Full name" :value="$value('customer_name')" required maxlength="100" autocomplete="name" />

                    <div class="grid gap-5 md:grid-cols-2">
                        <x-storefront.text-field
                            name="phone"
                            type="tel"
                            label="Mobile number"
                            :value="$value('phone')"
                            required
                            maxlength="30"
                            autocomplete="tel"
                            inputmode="tel"
                            placeholder="e.g. 70 123 456"
                            hint="We’ll call or WhatsApp you to confirm before delivery."
                        />
                        <x-storefront.text-field
                            name="email"
                            type="email"
                            label="Email (optional)"
                            :value="$value('email')"
                            maxlength="255"
                            autocomplete="email"
                            hint="For your order confirmation."
                        />
                    </div>
                </section>

                {{-- Delivery address --}}
                <section class="{{ $section }}" aria-labelledby="address-title" data-address>
                    <div class="flex flex-col gap-1">
                        <h2 id="address-title" class="font-display text-h3 font-medium">Delivery address</h2>
                        <p class="text-sm text-muted">We deliver anywhere in Lebanon. Couriers rely on your building and a nearby landmark, so the more detail the better.</p>
                    </div>

                    <div class="grid gap-5 md:grid-cols-2">
                        <div>
                            <label for="governorate" class="field-label">Governorate</label>
                            <select id="governorate" name="governorate" class="field" autocomplete="address-level1" required data-governorate @error('governorate') aria-invalid="true" aria-describedby="governorate-error" @enderror>
                                <option value="">Choose your governorate</option>
                                @foreach ($deliverable as $governorate)
                                    <option value="{{ $governorate->value }}" @selected($value('governorate') === $governorate->value)>{{ $governorate->label() }}</option>
                                @endforeach
                            </select>
                            @error('governorate')
                                <p id="governorate-error" class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="city" class="field-label">City or area</label>
                            <select id="city" name="city" class="field" autocomplete="address-level2" required data-city @error('city') aria-invalid="true" aria-describedby="city-error" @enderror>
                                <option value="">Choose your city or area</option>
                                @foreach ($deliverable as $governorate)
                                    @foreach ($governorate->districts() as $district => $cities)
                                        <optgroup label="{{ $district === $governorate->label() ? $district : $district.' · '.$governorate->label() }}" data-governorate="{{ $governorate->value }}">
                                            @foreach ($cities as $city)
                                                <option value="{{ $city }}" @selected($value('city') === $city && $value('governorate') === $governorate->value)>{{ $city }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                @endforeach
                                <option value="{{ CheckoutRequest::OTHER_CITY }}" @selected($value('city') === CheckoutRequest::OTHER_CITY)>Other, not listed</option>
                            </select>
                            @error('city')
                                <p id="city-error" class="field-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div data-show-when="city={{ CheckoutRequest::OTHER_CITY }}">
                        <x-storefront.text-field name="city_other" label="Your city, town or area" :value="$value('city_other')" maxlength="100" placeholder="e.g. Mar Roukoz" />
                    </div>

                    <x-storefront.text-field name="street" label="Street or neighbourhood" :value="$value('street')" required maxlength="255" autocomplete="address-line1" placeholder="e.g. Rue Abdel Wahab El Inglizi" />

                    <div class="grid gap-5 sm:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)]">
                        <x-storefront.text-field name="building" label="Building" :value="$value('building')" required maxlength="100" autocomplete="address-line2" placeholder="Name or number" />
                        <x-storefront.text-field name="floor" label="Floor (optional)" :value="$value('floor')" maxlength="20" placeholder="e.g. 3" />
                        <x-storefront.text-field name="apartment" label="Apartment (optional)" :value="$value('apartment')" maxlength="20" />
                    </div>

                    <x-storefront.text-field name="landmark" label="Nearby landmark (recommended)" :value="$value('landmark')" maxlength="255" placeholder="e.g. Next to the pharmacy, facing the church" hint="Helps the courier find you quickly." />

                    <x-admin.textarea name="delivery_notes" label="Delivery notes (optional)" :value="old('delivery_notes')" rows="2" maxlength="500" hint="e.g. Best time to call, or leave with the concierge." />
                </section>

                {{-- Payment --}}
                <section class="{{ $section }}" aria-labelledby="payment-title">
                    <h2 id="payment-title" class="font-display text-h3 font-medium">Payment</h2>
                    {{-- The only payment method, shown as a selected choice: a ring with a dot, like a chosen radio. --}}
                    <div class="flex items-start gap-4 border border-primary bg-surface p-4 text-sm">
                        <span class="mt-0.5 grid size-[1.125rem] shrink-0 place-items-center rounded-full border-[1.5px] border-primary" aria-hidden="true">
                            <span class="size-2 rounded-full bg-primary"></span>
                        </span>
                        <span class="flex grow flex-col gap-1">
                            <span class="flex items-center justify-between gap-4">
                                <span class="font-medium">Cash on delivery</span>
                                <span class="text-xs text-muted">US dollars</span>
                            </span>
                            <span class="text-muted">Pay when your order arrives. Please have the exact amount ready.</span>
                        </span>
                    </div>
                </section>
            </form>

            {{-- Order summary --}}
            <aside class="lg:col-span-5" aria-labelledby="summary-title">
                <div
                    class="flex flex-col gap-6 bg-cream p-6 md:p-8 lg:sticky lg:top-36"
                    data-checkout-summary
                    data-amount="{{ $afterDiscount + $giftWrapFee }}"
                    data-zones='@json($zoneData)'
                >
                    <div class="flex items-baseline justify-between gap-4">
                        <h2 id="summary-title" class="eyebrow">Your order</h2>
                        <a href="{{ route('cart.show') }}" class="link-underline text-xs">Edit bag or gift wrapping</a>
                    </div>

                    <ul class="flex flex-col gap-4">
                        @foreach ($lines as $line)
                            @php
                                $product = $line['product'];
                            @endphp
                            <li class="flex gap-4">
                                <div class="relative w-16 shrink-0">
                                    <div class="aspect-product overflow-hidden bg-surface">
                                        <x-storefront.image :photo="$product->images[0]" alt="" sizes="4rem" :widths="[120, 200]" class="size-full" />
                                    </div>
                                    <span class="absolute -top-2 -right-2 grid size-5 place-items-center rounded-full bg-ink text-[0.6875rem] font-semibold text-white tabular-nums">{{ $line['quantity'] }}</span>
                                </div>
                                <div class="flex min-w-0 grow items-start justify-between gap-4 text-sm">
                                    <div class="flex min-w-0 flex-col gap-0.5">
                                        <span class="font-medium">{{ $product->name }}</span>
                                        @if ($line['size'])
                                            <span class="text-xs text-muted">Size: US {{ $line['size'] }}</span>
                                        @endif
                                        @if ($line['giftWrap'])
                                            <span class="flex items-center gap-1 text-xs text-accent"><x-icon name="gift" class="size-4" /> Gift wrapped</span>
                                            @if ($line['giftNote'])
                                                <span class="text-xs text-muted italic">“{{ $line['giftNote'] }}”</span>
                                            @endif
                                        @endif
                                        <span class="sr-only">Quantity: {{ $line['quantity'] }}</span>
                                    </div>
                                    <x-storefront.price :amount="$product->price * $line['quantity']" class="shrink-0 text-sm" />
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    <dl class="flex flex-col gap-3 border-t border-line-strong pt-6 text-sm">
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
                                <dd class="font-semibold text-sale tabular-nums">−{{ Money::format($applied->discount) }}</dd>
                            </div>
                        @endif
                        @if ($lines->contains('giftWrap', true))
                            <div class="flex items-baseline justify-between gap-4">
                                <dt class="text-muted">Gift wrapping</dt>
                                <dd class="tabular-nums">{{ $giftWrapFee === 0 ? 'Free' : Money::format($giftWrapFee) }}</dd>
                            </div>
                        @endif
                        <div class="flex items-baseline justify-between gap-4">
                            <dt class="flex flex-col text-muted">
                                Delivery
                                <span class="text-xs" data-delivery-estimate>{{ $selectedZone?->estimate }}</span>
                            </dt>
                            <dd class="tabular-nums" data-delivery-fee>
                                @if ($deliveryFee === null)
                                    <span class="text-muted">Choose your governorate</span>
                                @else
                                    {{ $deliveryFee === 0 ? 'Free' : Money::format($deliveryFee) }}
                                @endif
                            </dd>
                        </div>
                        <div class="mt-2 flex items-baseline justify-between gap-4 border-t border-line-strong pt-4">
                            <dt class="font-semibold">Total <span class="font-normal text-muted">(cash on delivery)</span></dt>
                            <dd class="font-display text-xl font-medium tabular-nums" data-order-total>{{ Money::format($afterDiscount + $giftWrapFee + ($deliveryFee ?? 0)) }}</dd>
                        </div>
                    </dl>

                    <button type="submit" form="checkout-form" class="btn btn-primary btn-lg w-full">Place order</button>

                    <p class="text-xs text-muted">By placing your order you agree to pay the total in cash on delivery. We’ll contact you to confirm it first.</p>
                </div>
            </aside>
        </div>
    </div>
</x-layouts.storefront>
