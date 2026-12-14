@php
    $images = $product['images'];
    $lastIndex = count($images) - 1;
    $isPurchasable = $product['stock']->isPurchasable();
@endphp

<x-layouts.storefront :title="$product['name']" :description="$product['summary']">
    <div class="container-page pt-4 pb-14 lg:pt-6 lg:pb-20">
        <nav aria-label="Breadcrumb" class="mb-4 lg:mb-6">
            <ol class="breadcrumb">
                <li><a href="{{ route('home') }}">Home</a></li>
                <li><a href="{{ $category['url'] ?? '#' }}">{{ $product['category'] }}</a></li>
                <li aria-current="page" class="text-ink">{{ $product['name'] }}</li>
            </ol>
        </nav>

        <div class="grid gap-8 lg:grid-cols-12 lg:gap-12 xl:gap-16">
            {{-- Gallery: swipe row on mobile, editorial grid from lg --}}
            <div class="lg:col-span-7" data-gallery>
                <ul
                    class="no-scrollbar -mx-4 flex snap-x snap-mandatory overflow-x-auto md:-mx-6 lg:mx-0 lg:grid lg:grid-cols-2 lg:gap-3 lg:overflow-visible"
                    aria-label="{{ $product['name'] }} images"
                    data-gallery-track
                >
                    @foreach ($images as $index => $photo)
                        @php
                            $isWide = $index === 0 || ($index === $lastIndex && $lastIndex % 2 === 1);
                        @endphp
                        <li @class(['w-full shrink-0 snap-center lg:w-auto', 'lg:col-span-2' => $isWide])>
                            <div class="relative aspect-product overflow-hidden bg-surface">
                                <x-storefront.image
                                    :photo="$photo"
                                    :alt="$product['name'].', view '.($index + 1).' of '.count($images)"
                                    :sizes="$isWide ? '(min-width: 1024px) 55vw, 100vw' : '(min-width: 1024px) 28vw, 100vw'"
                                    :widths="[600, 900, 1200, 1600]"
                                    :loading="$index === 0 ? 'eager' : 'lazy'"
                                    :fetchpriority="$index === 0 ? 'high' : 'auto'"
                                    class="size-full"
                                />

                                @if ($index === 0 && ($product['badge'] || ! $isPurchasable))
                                    <span @class([
                                        'badge absolute top-4 left-4',
                                        'badge-sale' => $isPurchasable && $product['badge'] === 'Sale',
                                        'badge-soft' => $isPurchasable && $product['badge'] === 'New',
                                    ])>{{ $isPurchasable ? $product['badge'] : 'Sold out' }}</span>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>

                @if (count($images) > 1)
                    <div class="mt-4 flex justify-center gap-2 lg:hidden" aria-hidden="true">
                        @foreach ($images as $index => $photo)
                            <span
                                class="h-0.5 w-6 bg-line-strong transition-colors data-active:bg-ink"
                                @if ($index === 0) data-active @endif
                                data-gallery-dot
                            ></span>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Product information --}}
            <div class="lg:col-span-5">
                <div class="flex flex-col gap-6 lg:sticky lg:top-36">
                    <div class="flex flex-col gap-3">
                        <p class="eyebrow text-accent">
                            <a href="{{ $collection['url'] ?? '#' }}" class="hover:text-ink">{{ $product['collection'] }} collection</a>
                        </p>
                        <h1 class="font-display text-h1 font-medium">{{ $product['name'] }}</h1>
                        <p class="text-muted">{{ $product['summary'] }}</p>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-y border-line py-5">
                        <x-storefront.price :amount="$product['price']" :compare-at="$product['compare_at_price']" class="text-xl" />
                        <x-storefront.stock-status :status="$product['stock']" :quantity="$product['stock_quantity']" />
                    </div>

                    <dl class="grid grid-cols-[auto_1fr] gap-x-8 gap-y-2 text-sm">
                        <dt class="text-muted">Category</dt>
                        <dd><a href="{{ $category['url'] ?? '#' }}" class="link">{{ $product['category'] }}</a></dd>

                        <dt class="text-muted">Collection</dt>
                        <dd><a href="{{ $collection['url'] ?? '#' }}" class="link">{{ $product['collection'] }}</a></dd>

                        <dt class="text-muted">Reference</dt>
                        <dd class="tabular-nums">{{ $product['sku'] }}</dd>
                    </dl>

                    {{-- Purchase (cart not built yet: buttons are inert) --}}
                    <form class="flex flex-col gap-4" onsubmit="return false">
                        @if ($product['sizes'])
                            <div>
                                <div class="flex items-baseline justify-between">
                                    <label for="size" class="field-label">Ring size</label>
                                    <a href="#" class="link-underline text-xs text-muted">Size guide</a>
                                </div>
                                <select id="size" name="size" class="field" @disabled(! $isPurchasable)>
                                    <option value="">Select your size</option>
                                    @foreach ($product['sizes'] as $size)
                                        <option value="{{ $size }}">US {{ $size }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div class="flex gap-3">
                            @if ($isPurchasable)
                                <button type="submit" class="btn btn-primary btn-lg grow">
                                    <x-icon name="bag" class="size-5" />
                                    Add to bag
                                </button>
                            @else
                                <button type="button" class="btn btn-primary btn-lg grow" disabled>Sold out</button>
                            @endif

                            <button type="button" class="btn btn-outline btn-icon size-13 shrink-0" aria-label="Add {{ $product['name'] }} to wishlist">
                                <x-icon name="heart" class="size-5" />
                            </button>
                        </div>

                        @unless ($isPurchasable)
                            <button type="button" class="btn btn-secondary w-full">Notify me when it's back</button>
                        @endunless
                    </form>

                    <ul class="flex flex-col gap-2.5 text-sm">
                        <li class="flex items-center gap-3">
                            <x-icon name="truck" class="size-5 text-accent" />
                            {{ $isPurchasable ? 'Free insured delivery in 2–4 business days' : 'Expected back in 4–6 weeks' }}
                        </li>
                        <li class="flex items-center gap-3">
                            <x-icon name="returns" class="size-5 text-accent" />
                            Free returns and exchanges within 60 days
                        </li>
                        <li class="flex items-center gap-3">
                            <x-icon name="gift" class="size-5 text-accent" />
                            Arrives gift-wrapped with a handwritten note
                        </li>
                    </ul>

                    {{-- Details accordion --}}
                    <div class="border-t border-line">
                        <details class="group border-b border-line" open>
                            <summary class="flex cursor-pointer list-none items-center justify-between py-4 text-xs font-semibold tracking-nav uppercase [&::-webkit-details-marker]:hidden">
                                Description
                                <x-icon name="plus" class="size-4 transition-transform group-open:rotate-45" />
                            </summary>
                            <p class="pb-5 text-sm leading-relaxed text-muted">{{ $product['description'] }}</p>
                        </details>

                        <details class="group border-b border-line">
                            <summary class="flex cursor-pointer list-none items-center justify-between py-4 text-xs font-semibold tracking-nav uppercase [&::-webkit-details-marker]:hidden">
                                Details &amp; materials
                                <x-icon name="plus" class="size-4 transition-transform group-open:rotate-45" />
                            </summary>
                            <dl class="grid grid-cols-[auto_1fr] gap-x-8 gap-y-2 pb-5 text-sm">
                                @foreach ($product['details'] as $label => $value)
                                    <dt class="text-muted">{{ $label }}</dt>
                                    <dd>{{ $value }}</dd>
                                @endforeach
                            </dl>
                        </details>

                        <details class="group border-b border-line">
                            <summary class="flex cursor-pointer list-none items-center justify-between py-4 text-xs font-semibold tracking-nav uppercase [&::-webkit-details-marker]:hidden">
                                Shipping &amp; returns
                                <x-icon name="plus" class="size-4 transition-transform group-open:rotate-45" />
                            </summary>
                            <p class="pb-5 text-sm leading-relaxed text-muted">
                                Every order ships fully insured with tracking and a signature on delivery. Changed your mind?
                                Return or exchange unworn pieces within 60 days, free of charge.
                            </p>
                        </details>

                        <details class="group border-b border-line">
                            <summary class="flex cursor-pointer list-none items-center justify-between py-4 text-xs font-semibold tracking-nav uppercase [&::-webkit-details-marker]:hidden">
                                Care
                                <x-icon name="plus" class="size-4 transition-transform group-open:rotate-45" />
                            </summary>
                            <p class="pb-5 text-sm leading-relaxed text-muted">
                                Put jewelry on last and take it off first. Clean with warm water and a soft brush, and store each
                                piece separately in its pouch. Bring it back to us any time for complimentary cleaning.
                            </p>
                        </details>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- From the collection --}}
    @if ($collection)
        <section class="bg-cream" aria-labelledby="collection-title">
            <div class="mx-auto grid max-w-[120rem] md:grid-cols-2">
                <div class="relative aspect-[4/3] md:aspect-auto md:min-h-[26rem] lg:min-h-[32rem]">
                    <x-storefront.image
                        :photo="$collection['image']"
                        :alt="$collection['name'].' collection'"
                        sizes="(min-width: 768px) 50vw, 100vw"
                        :widths="[600, 900, 1400]"
                        class="absolute inset-0 size-full"
                    />
                </div>
                <div class="flex items-center px-4 py-12 md:px-12 lg:px-20">
                    <div class="flex max-w-md flex-col gap-5">
                        <p class="eyebrow text-accent">From the collection</p>
                        <h2 id="collection-title" class="font-display text-h1 font-medium">{{ $collection['name'] }}</h2>
                        <p class="text-muted">{{ $collection['description'] }}</p>
                        <div>
                            <a href="{{ $collection['url'] }}" class="btn btn-outline">Explore {{ $collection['name'] }}</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- Related products --}}
    @if ($related)
        <section class="section-y" aria-labelledby="related-title">
            <div class="container-page flex flex-col gap-10">
                <x-storefront.section-heading
                    id="related-title"
                    eyebrow="Complete the look"
                    title="You may also like"
                    :link="['label' => 'Shop all '.Str::lower($product['category']), 'url' => $category['url'] ?? '#']"
                />

                <div class="product-grid md:grid-cols-2 lg:grid-cols-4">
                    @foreach ($related as $relatedProduct)
                        <x-storefront.product-card :product="$relatedProduct" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</x-layouts.storefront>
