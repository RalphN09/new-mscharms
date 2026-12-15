@php
    /**
     * @var array{q: string, category: list<string>, price: ?string, in_stock: bool, on_sale: bool, sort: string} $filters
     * @var \Illuminate\Database\Eloquent\Collection<int, \App\Models\Category> $categories
     * @var \Illuminate\Support\Collection<int, int> $categoryCounts
     * @var array<string, array{label: string, min: ?int, max: ?int}> $priceRanges
     * @var array<string, string> $sorts
     * @var list<array{label: string, url: string}> $activeFilters
     * @var string $clearFiltersUrl
     * @var \Illuminate\Pagination\LengthAwarePaginator $products
     */
    $results = $products->total();
    $searchTerms = $filters['q'];
@endphp

<x-layouts.storefront
    :title="$searchTerms !== '' ? 'Search: '.$searchTerms : 'Search'"
    description="Search fine jewelry by name, stone, metal or category, and filter by price and availability."
>
    <form action="{{ route('search') }}" method="GET" role="search" class="container-page pt-4 pb-14 lg:pt-6 lg:pb-20" data-filter-form>
        <nav aria-label="Breadcrumb" class="mb-8 lg:mb-12">
            <ol class="breadcrumb">
                <li><a href="{{ route('home') }}">Home</a></li>
                <li aria-current="page" class="text-ink">Search</li>
            </ol>
        </nav>

        <header class="mx-auto mb-10 flex max-w-2xl flex-col gap-4 lg:mb-14">
            <h1 class="eyebrow text-center text-accent">Search</h1>

            <div class="relative">
                <label for="search-query" class="sr-only">Search jewelry</label>
                <input
                    id="search-query"
                    type="search"
                    name="q"
                    value="{{ $searchTerms }}"
                    maxlength="{{ \App\Http\Controllers\SearchController::MAX_QUERY_LENGTH }}"
                    placeholder="Rings, pearls, diamonds…"
                    autocomplete="off"
                    enterkeyhint="search"
                    class="field-underline pr-12 font-display text-h2"
                    @if ($searchTerms === '') autofocus @endif
                >
                <button type="submit" class="btn-icon absolute top-1/2 right-0 grid -translate-y-1/2 place-items-center hover:text-accent">
                    <span class="sr-only">Search</span>
                    <x-icon name="search" class="size-6" />
                </button>
            </div>

            <p class="text-center text-sm text-muted" aria-live="polite">
                @if ($searchTerms !== '')
                    {{ $results }} {{ Str::plural('result', $results) }} for <span class="text-ink">“{{ $searchTerms }}”</span>
                @else
                    {{ $results }} {{ Str::plural('piece', $results) }} to explore
                @endif
            </p>
        </header>

        <div class="grid gap-8 lg:grid-cols-[14rem_minmax(0,1fr)] lg:gap-12">
            {{-- Filters: always visible from lg; on smaller screens a toggle reveals them (JavaScript hides them first). --}}
            <aside aria-labelledby="filters-title" class="lg:sticky lg:top-36 lg:self-start">
                <div class="hidden items-center justify-between gap-4 border-y border-line py-3 lg:hidden" data-filters-bar>
                    <button
                        type="button"
                        class="nav-link gap-2 text-xs"
                        aria-controls="search-filters"
                        aria-expanded="false"
                        data-filters-toggle
                    >
                        Filters
                        @if (count($activeFilters) > 0)
                            <span class="grid size-5 place-items-center rounded-full bg-primary text-[0.625rem] text-white">{{ count($activeFilters) }}</span>
                        @endif
                        <x-icon name="plus" class="size-4" />
                    </button>
                </div>

                <div id="search-filters" class="flex flex-col gap-8 pt-6 lg:pt-0" data-filters>
                    <h2 id="filters-title" class="sr-only">Filters</h2>

                    <fieldset class="flex flex-col gap-3">
                        <legend class="eyebrow mb-3">Category</legend>
                        @foreach ($categories as $category)
                            @php
                                $count = (int) $categoryCounts->get($category->id, 0);
                                $isChecked = in_array($category->slug, $filters['category'], true);
                            @endphp
                            <label @class(['flex cursor-pointer items-center gap-3 text-sm', 'text-subtle' => $count === 0 && ! $isChecked])>
                                <input
                                    type="checkbox"
                                    name="category[]"
                                    value="{{ $category->slug }}"
                                    class="size-4 accent-primary"
                                    @checked($isChecked)
                                    @disabled($count === 0 && ! $isChecked)
                                >
                                <span class="grow">{{ $category->name }}</span>
                                <span class="text-xs text-muted tabular-nums">{{ $count }}</span>
                            </label>
                        @endforeach
                    </fieldset>

                    <fieldset class="flex flex-col gap-3">
                        <legend class="eyebrow mb-3">Price</legend>
                        <label class="flex cursor-pointer items-center gap-3 text-sm">
                            <input type="radio" name="price" value="" class="size-4 accent-primary" @checked($filters['price'] === null)>
                            Any price
                        </label>
                        @foreach ($priceRanges as $key => $range)
                            <label class="flex cursor-pointer items-center gap-3 text-sm">
                                <input type="radio" name="price" value="{{ $key }}" class="size-4 accent-primary" @checked($filters['price'] === $key)>
                                {{ $range['label'] }}
                            </label>
                        @endforeach
                    </fieldset>

                    <fieldset class="flex flex-col gap-3">
                        <legend class="eyebrow mb-3">Availability</legend>
                        <label class="flex cursor-pointer items-center gap-3 text-sm">
                            <input type="checkbox" name="in_stock" value="1" class="size-4 accent-primary" @checked($filters['in_stock'])>
                            In stock only
                        </label>
                        <label class="flex cursor-pointer items-center gap-3 text-sm">
                            <input type="checkbox" name="on_sale" value="1" class="size-4 accent-primary" @checked($filters['on_sale'])>
                            On sale
                        </label>
                    </fieldset>

                    <div class="flex flex-wrap items-center gap-4 border-t border-line pt-6" data-filter-actions>
                        <button type="submit" class="btn btn-primary btn-sm">Apply filters</button>
                        @if (count($activeFilters) > 0)
                            <a href="{{ $clearFiltersUrl }}" class="link-underline text-sm">Clear all</a>
                        @endif
                    </div>
                </div>
            </aside>

            <section aria-labelledby="results-title" class="flex flex-col gap-8">
                <h2 id="results-title" class="sr-only">Results</h2>

                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    @if (count($activeFilters) > 0)
                        <ul class="flex flex-wrap items-center gap-2" aria-label="Active filters">
                            @foreach ($activeFilters as $activeFilter)
                                <li>
                                    <a href="{{ $activeFilter['url'] }}" class="inline-flex items-center gap-1.5 rounded-control bg-cream px-3 py-1.5 text-xs font-medium transition-colors hover:bg-line">
                                        {{ $activeFilter['label'] }}
                                        <x-icon name="close" class="size-3.5" />
                                        <span class="sr-only">(remove filter)</span>
                                    </a>
                                </li>
                            @endforeach
                            <li><a href="{{ $clearFiltersUrl }}" class="link-underline ml-1 text-xs text-muted">Clear all</a></li>
                        </ul>
                    @else
                        <span class="hidden sm:block"></span>
                    @endif

                    <div class="flex shrink-0 items-center gap-3">
                        <label for="search-sort" class="text-xs tracking-nav text-muted uppercase">Sort</label>
                        <select id="search-sort" name="sort" class="field min-h-10 w-auto py-2 text-sm" data-submit-on-change data-default-value="{{ $filters['q'] === '' ? 'newest' : 'relevance' }}">
                            @foreach ($sorts as $value => $label)
                                <option value="{{ $value }}" @selected($filters['sort'] === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                @if ($products->isNotEmpty())
                    <div class="product-grid product-grid-with-filters">
                        @foreach ($products as $product)
                            <x-storefront.product-card :product="$product" />
                        @endforeach
                    </div>

                    <x-storefront.pagination :paginator="$products" />
                @else
                    <div class="flex flex-col items-center gap-5 border-y border-line px-4 py-16 text-center">
                        <h3 class="font-display text-h2 font-medium">
                            @if ($searchTerms !== '')
                                No results for “{{ $searchTerms }}”
                            @else
                                No pieces match these filters
                            @endif
                        </h3>
                        <p class="max-w-md text-muted">
                            {{ count($activeFilters) > 0
                                ? 'Check the spelling, try a broader word such as “ring” or “gold”, or remove a filter.'
                                : 'Check the spelling or try a broader word such as “ring” or “gold”.' }}
                        </p>
                        <div class="flex flex-wrap justify-center gap-3">
                            @if (count($activeFilters) > 0)
                                <a href="{{ $clearFiltersUrl }}" class="btn btn-primary">Clear filters</a>
                            @endif
                            <a href="{{ route('collections') }}" @class(['btn', 'btn-outline' => count($activeFilters) > 0, 'btn-primary' => count($activeFilters) === 0])>Browse collections</a>
                        </div>
                    </div>
                @endif
            </section>
        </div>
    </form>
</x-layouts.storefront>
