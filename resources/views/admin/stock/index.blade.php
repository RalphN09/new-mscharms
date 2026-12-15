@php
    /**
     * @var \Illuminate\Pagination\LengthAwarePaginator<int, \App\Models\Product> $products
     */
    $threshold = (int) config('storefront.low_stock_threshold');
@endphp

<x-layouts.admin title="Stock">
    <x-admin.page-header
        title="Stock"
        :intro="'Type the number you have and press Save. Sold-out pieces are listed first, then pieces with '.$threshold.' or fewer left.'"
    />

    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <nav aria-label="Filter stock">
            <ul class="flex flex-wrap gap-2 text-sm">
                <li>
                    <a href="{{ route('admin.stock.index', array_filter(['q' => $search])) }}" @class(['rounded-control px-3 py-1.5', 'bg-ink text-white' => $filter === null, 'bg-canvas text-muted hover:text-ink' => $filter !== null]) @if ($filter === null) aria-current="page"@endif>All pieces</a>
                </li>
                <li>
                    <a href="{{ route('admin.stock.index', array_filter(['q' => $search, 'filter' => 'attention'])) }}" @class(['rounded-control px-3 py-1.5', 'bg-ink text-white' => $filter === 'attention', 'bg-canvas text-muted hover:text-ink' => $filter !== 'attention']) @if ($filter === 'attention') aria-current="page"@endif>
                        Low or sold out <span class="tabular-nums opacity-70">{{ $attentionCount }}</span>
                    </a>
                </li>
            </ul>
        </nav>

        <form method="GET" action="{{ route('admin.stock.index') }}" class="flex gap-2" role="search">
            @if ($filter)
                <input type="hidden" name="filter" value="{{ $filter }}">
            @endif
            <label for="q" class="sr-only">Search</label>
            <input id="q" name="q" type="search" value="{{ $search }}" class="field w-56" placeholder="Name or product code">
            <button type="submit" class="btn btn-outline">Search</button>
        </form>
    </div>

    @error('stock_quantity')
        <p class="flex items-center gap-3 border border-sale bg-canvas px-4 py-3 text-sm text-sale" role="alert">
            <x-icon name="warning" class="size-5" /> {{ $message }}
        </p>
    @enderror

    @if ($products->isEmpty())
        <div class="flex flex-col items-center gap-3 border border-line bg-canvas px-6 py-14 text-center">
            <x-icon name="check" class="size-8 text-success" />
            <h2 class="font-display text-h3 font-medium">{{ $filter ? 'Nothing is low or sold out' : 'No pieces found' }}</h2>
        </div>
    @else
        <div class="border border-line bg-canvas">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Product</th>
                        <th scope="col">Status</th>
                        <th scope="col">In stock</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($products as $product)
                        <tr>
                            <td data-primary>
                                <a href="{{ route('admin.products.edit', $product) }}" class="flex flex-col font-medium hover:text-accent">
                                    {{ $product->name }}
                                    <span class="text-xs font-normal text-muted">{{ $product->sku }} · {{ $product->category->name }}@unless ($product->isPublished()) · Hidden @endunless</span>
                                </a>
                            </td>
                            <td data-label="Status">
                                <x-storefront.stock-status :status="$product->stock_status" :quantity="$product->stock_quantity" />
                            </td>
                            <td data-label="In stock">
                                <x-admin.stock-form :product="$product" />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <x-storefront.pagination :paginator="$products" />
    @endif
</x-layouts.admin>
