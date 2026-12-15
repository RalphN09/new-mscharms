@php
    /**
     * @var \App\Models\Category $category
     * @var \Illuminate\Database\Eloquent\Collection<int, \App\Models\Category> $categories
     * @var \Illuminate\Pagination\LengthAwarePaginator $products
     */
    $pieces = $products->total();
@endphp

<x-layouts.storefront :title="$category->name" :description="$category->description ?: 'Shop '.Str::lower($category->name).' in gold, diamonds and pearls.'">
    <div class="container-page pt-4 pb-14 lg:pt-6 lg:pb-20">
        <nav aria-label="Breadcrumb" class="mb-8 lg:mb-12">
            <ol class="breadcrumb">
                <li><a href="{{ route('home') }}">Home</a></li>
                <li><a href="{{ route('collections') }}">Collections</a></li>
                <li aria-current="page" class="text-ink">{{ $category->name }}</li>
            </ol>
        </nav>

        <header class="mb-8 flex flex-col items-center gap-3 text-center lg:mb-10">
            <p class="eyebrow text-accent">{{ $pieces }} {{ Str::plural('piece', $pieces) }}</p>
            <h1 class="display-title">{{ $category->name }}</h1>
            @if ($category->description)
                <p class="max-w-xl text-muted">{{ $category->description }}</p>
            @endif
        </header>

        {{-- Category switcher: spread across the row on mobile, centered from sm --}}
        <nav aria-label="Categories" class="mb-10 border-y border-line lg:mb-14">
            <ul class="no-scrollbar flex h-12 items-center justify-between gap-6 overflow-x-auto sm:justify-center sm:gap-10">
                @foreach ($categories as $item)
                    <li class="shrink-0">
                        <a
                            href="{{ route('categories.show', $item) }}"
                            class="nav-link text-xs"
                            @if ($item->is($category)) aria-current="page"@endif
                        >{{ $item->name }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>

        @if ($products->isNotEmpty())
            <section aria-labelledby="category-grid-title" class="flex flex-col gap-10">
                <h2 id="category-grid-title" class="sr-only">{{ $category->name }}</h2>

                <div class="product-grid">
                    @foreach ($products as $product)
                        <x-storefront.product-card :product="$product" />
                    @endforeach
                </div>

                <x-storefront.pagination :paginator="$products" />
            </section>
        @else
            <div class="flex flex-col items-center gap-5 border-y border-line py-16 text-center">
                <h2 class="font-display text-h2 font-medium">New pieces are on their way</h2>
                <p class="max-w-md text-muted">There is nothing in {{ Str::lower($category->name) }} just yet. In the meantime, see what has just arrived.</p>
                <a href="{{ route('new-arrivals') }}" class="btn btn-primary">Shop new arrivals</a>
            </div>
        @endif
    </div>
</x-layouts.storefront>
