@php
    use App\Support\Money;

    /**
     * @var \Illuminate\Support\Collection<int, \App\Models\DeliveryZone> $zones
     * @var bool $giftWrapOffered
     * @var int $giftWrapFee  per piece, in cents
     */
@endphp

<x-layouts.admin title="Delivery & gift wrapping">
    <x-admin.page-header title="Delivery & gift wrapping" intro="What shoppers pay for delivery in each governorate, and when to expect it. Orders are paid in cash on delivery. Changes apply to checkout right away; orders already placed keep their fee." />

    @if ($errors->hasAny(collect($errors->keys())->reject(fn ($key) => $key === 'page')->all()))
        <p class="flex items-center gap-3 border border-sale bg-canvas px-4 py-3 text-sm text-sale" role="alert">
            <x-icon name="warning" class="size-5" />
            Some fees need fixing. They are marked in red below.
        </p>
    @endif

    <form method="POST" action="{{ route('admin.delivery.update') }}" class="flex flex-col gap-6" novalidate>
        @csrf
        @method('PUT')

        <div class="border border-line bg-canvas">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Governorate</th>
                        <th scope="col">Delivery fee ($)</th>
                        <th scope="col">Free from ($)</th>
                        <th scope="col">Delivery time</th>
                        <th scope="col">We deliver here</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($zones as $zone)
                        @php
                            $key = $zone->governorate->value;
                            $name = fn (string $field): string => "zones[{$key}][{$field}]";
                            $old = fn (string $field, mixed $default): mixed => old("zones.{$key}.{$field}", $default);
                        @endphp
                        <tr>
                            <td data-primary class="font-medium">{{ $zone->governorate->label() }}</td>
                            <td data-label="Delivery fee ($)">
                                <input
                                    type="text"
                                    name="{{ $name('fee') }}"
                                    value="{{ $old('fee', $zone->exists ? Money::toDollars($zone->fee) : '5') }}"
                                    inputmode="decimal"
                                    class="field w-24"
                                    aria-label="Delivery fee for {{ $zone->governorate->label() }}, in dollars"
                                    @error("zones.{$key}.fee") aria-invalid="true" @enderror
                                >
                                @error("zones.{$key}.fee")
                                    <p class="field-error">{{ $message }}</p>
                                @enderror
                            </td>
                            <td data-label="Free from ($)">
                                <input
                                    type="text"
                                    name="{{ $name('free_over') }}"
                                    value="{{ $old('free_over', $zone->free_over !== null ? Money::toDollars($zone->free_over) : null) }}"
                                    inputmode="decimal"
                                    class="field w-28"
                                    placeholder="Never"
                                    aria-label="Free delivery from this order total in {{ $zone->governorate->label() }}, in dollars"
                                    @error("zones.{$key}.free_over") aria-invalid="true" @enderror
                                >
                                @error("zones.{$key}.free_over")
                                    <p class="field-error">{{ $message }}</p>
                                @enderror
                            </td>
                            <td data-label="Delivery time">
                                <input
                                    type="text"
                                    name="{{ $name('estimate') }}"
                                    value="{{ $old('estimate', $zone->estimate) }}"
                                    maxlength="60"
                                    class="field min-w-44"
                                    placeholder="e.g. 2–4 business days"
                                    aria-label="Delivery time for {{ $zone->governorate->label() }}"
                                >
                            </td>
                            <td data-label="We deliver here">
                                <input type="hidden" name="{{ $name('is_active') }}" value="0">
                                <input
                                    type="checkbox"
                                    name="{{ $name('is_active') }}"
                                    value="1"
                                    class="size-5 accent-primary"
                                    aria-label="Deliver to {{ $zone->governorate->label() }}"
                                    @checked($old('is_active', $zone->is_active))
                                >
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <ul class="flex flex-col gap-1 text-xs text-muted">
            <li>“Free from” makes delivery free when the order total after any discount reaches that amount. Leave it empty to always charge the fee.</li>
            <li>Shoppers can’t choose a governorate you don’t deliver to.</li>
        </ul>

        <section class="flex flex-col gap-5 border border-line bg-canvas p-5 md:p-6" aria-labelledby="gift-title">
            <div class="flex flex-col gap-1">
                <h2 id="gift-title" class="eyebrow">Gift wrapping</h2>
                <p class="text-sm text-muted">Shoppers tick “Gift wrap this piece” in their bag and can add a card note. The price is per wrapped piece, is never discounted, and orders already placed keep theirs.</p>
            </div>
            <label class="flex cursor-pointer items-start gap-3 text-sm">
                <input type="hidden" name="gift_wrap_enabled" value="0">
                <input type="checkbox" name="gift_wrap_enabled" value="1" class="mt-0.5 size-5 accent-primary" @checked(old('gift_wrap_enabled', $giftWrapOffered))>
                <span>
                    <span class="font-medium">Offer gift wrapping</span>
                    <span class="block text-xs text-muted">Untick to hide the option from the bag.</span>
                </span>
            </label>
            <div class="max-w-xs">
                <x-storefront.text-field
                    name="gift_wrap_fee"
                    label="Price per piece ($)"
                    :value="old('gift_wrap_fee', Money::toDollars($giftWrapFee))"
                    inputmode="decimal"
                    hint="0 makes gift wrapping free."
                />
            </div>
        </section>

        <div class="flex flex-wrap items-center gap-4">
            <button type="submit" class="btn btn-primary">Save delivery &amp; gift wrapping</button>
        </div>
    </form>
</x-layouts.admin>
