@php
    /**
     * @var array<string, array{label: string, min: ?int, max: ?int}> $priceRanges
     * @var string|null $selectedRange
     * @var \Illuminate\Pagination\LengthAwarePaginator $products
     */
    $pieces = $products->total();
    $filters = ['All gifts' => null, ...collect($priceRanges)->mapWithKeys(fn (array $range, string $key): array => [$range['label'] => $key])->all()];
@endphp

<x-layouts.storefront
    :title="$selectedRange ? 'Gifts '.Str::lcfirst($priceRanges[$selectedRange]['label']) : 'Gifts'"
    description="Fine jewelry gifts in gold, diamonds and pearls, delivered in our signature box with a handwritten note."
>
    <div class="container-page pt-4 pb-14 lg:pt-6 lg:pb-20">
        <nav aria-label="Breadcrumb" class="mb-8 lg:mb-12">
            <ol class="breadcrumb">
                <li><a href="{{ route('home') }}">Home</a></li>
                <li aria-current="page" class="text-ink">Gifts</li>
            </ol>
        </nav>

        <header class="mb-8 flex flex-col items-center gap-3 text-center lg:mb-10">
            <p class="eyebrow text-accent">{{ $pieces }} {{ Str::plural('piece', $pieces) }}</p>
            <h1 class="display-title">Gifts they will keep forever</h1>
            <p class="max-w-xl text-muted">
                Every order arrives in our signature box with a handwritten note. Not sure? Exchanges are free for 60 days.
            </p>
        </header>

        {{-- Price filter: spread across the row on mobile, centered from sm --}}
        <nav aria-label="Gift price ranges" class="mb-10 border-y border-line lg:mb-14">
            <ul class="no-scrollbar -mx-4 flex h-12 items-center gap-6 overflow-x-auto px-4 sm:mx-0 sm:justify-center sm:gap-10 sm:px-0">
                @foreach ($filters as $label => $key)
                    <li class="shrink-0">
                        <a
                            href="{{ route('gifts', array_filter(['price' => $key])) }}"
                            class="nav-link text-xs"
                            @if ($key === $selectedRange) aria-current="page"@endif
                        >{{ $label }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>

        @if ($products->isNotEmpty())
            <section aria-labelledby="gifts-grid-title" class="flex flex-col gap-10">
                <h2 id="gifts-grid-title" class="sr-only">{{ $selectedRange ? $priceRanges[$selectedRange]['label'] : 'All gifts' }}</h2>

                <div class="product-grid">
                    @foreach ($products as $product)
                        <x-storefront.product-card :product="$product" />
                    @endforeach
                </div>

                <x-storefront.pagination :paginator="$products" />
            </section>
        @else
            <div class="flex flex-col items-center gap-5 border-y border-line py-16 text-center">
                <h2 class="font-display text-h2 font-medium">Nothing in this range just yet</h2>
                <p class="max-w-md text-muted">New pieces arrive from the atelier often. In the meantime, browse every gift.</p>
                <a href="{{ route('gifts') }}" class="btn btn-primary">Shop all gifts</a>
            </div>
        @endif
    </div>

    {{-- Gifting services --}}
    <section class="bg-cream" aria-labelledby="gift-services-title">
        <div class="container-page flex flex-col gap-10 py-12 lg:py-14">
            <h2 id="gift-services-title" class="eyebrow text-center text-accent">The art of giving</h2>

            <ul class="grid grid-cols-2 gap-x-6 gap-y-10 lg:grid-cols-4">
                @foreach ([
                    ['icon' => 'gift', 'title' => 'Signature gift box', 'text' => 'Wrapped by hand, with a handwritten note.'],
                    ['icon' => 'pen', 'title' => 'Complimentary engraving', 'text' => 'Add initials or a date to make it theirs.'],
                    ['icon' => 'returns', 'title' => '60-day exchanges', 'text' => 'Not quite right? Exchanges are always free.'],
                    ['icon' => 'truck', 'title' => 'Free insured shipping', 'text' => 'Tracked delivery on every order, worldwide.'],
                ] as $service)
                    <li class="flex flex-col items-center gap-3 text-center">
                        <x-icon :name="$service['icon']" class="size-7 text-accent" />
                        <h3 class="text-xs font-semibold tracking-nav uppercase">{{ $service['title'] }}</h3>
                        <p class="max-w-56 text-sm text-muted">{{ $service['text'] }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
</x-layouts.storefront>
