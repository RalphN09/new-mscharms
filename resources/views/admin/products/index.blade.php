@php
    /**
     * @var \Illuminate\Pagination\LengthAwarePaginator<int, \App\Models\Product> $products
     * @var \Illuminate\Support\Collection<int, \App\Models\Category> $categories
     * @var array<string, string> $statuses
     */
@endphp

<x-layouts.admin title="Products">
    <x-admin.page-header title="Products" intro="Every piece in the shop, including hidden ones. Hidden pieces are not shown to shoppers.">
        <a href="{{ route('admin.products.create') }}" class="btn btn-primary">
            <x-icon name="plus" />
            Add a product
        </a>
    </x-admin.page-header>

    <form method="GET" action="{{ route('admin.products.index') }}" class="grid gap-3 border border-line bg-canvas p-4 sm:grid-cols-[minmax(0,1fr)_auto_auto_auto] sm:items-end" role="search" data-auto-submit>
        <div>
            <label for="q" class="field-label">Search</label>
            <input id="q" name="q" type="search" value="{{ $search }}" class="field" placeholder="Name or product code">
        </div>
        <div>
            <label for="category" class="field-label">Category</label>
            <select id="category" name="category" class="field">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected($categoryId === $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="status" class="field-label">Show</label>
            <select id="status" name="status" class="field">
                <option value="">Everything</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-outline">Search</button>
    </form>

    @if ($products->isEmpty())
        <div class="flex flex-col items-center gap-4 border border-line bg-canvas px-6 py-14 text-center">
            <x-icon name="cube" class="size-8 text-accent" />
            <h2 class="font-display text-h3 font-medium">No products found</h2>
            <p class="max-w-md text-sm text-muted">
                @if ($search !== '' || $categoryId || $status)
                    Nothing matches these filters. <a href="{{ route('admin.products.index') }}" class="link-underline">Show every product</a>
                @else
                    Add your first piece to start selling.
                @endif
            </p>
        </div>
    @else
        <div class="border border-line bg-canvas">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Product</th>
                        <th scope="col">Category</th>
                        <th scope="col" class="text-right">Price</th>
                        <th scope="col">Stock</th>
                        <th scope="col">On the site</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($products as $product)
                        <tr>
                            <td data-primary>
                                <a href="{{ route('admin.products.edit', $product) }}" class="flex items-center gap-3 font-medium hover:text-accent">
                                    <span class="block size-12 shrink-0 overflow-hidden bg-surface">
                                        @if ($product->images[0] ?? null)
                                            <x-storefront.image :photo="$product->images[0]" alt="" :widths="[120]" sizes="48px" class="size-full" />
                                        @endif
                                    </span>
                                    <span class="flex flex-col">
                                        {{ $product->name }}
                                        <span class="text-xs font-normal text-muted">{{ $product->sku }}</span>
                                    </span>
                                </a>
                            </td>
                            <td data-label="Category">{{ $product->category->name }}</td>
                            <td data-label="Price" class="text-right">
                                <x-storefront.price :amount="$product->price" :compare-at="$product->compare_at_price" class="justify-end" />
                            </td>
                            <td data-label="Stock">
                                <x-storefront.stock-status :status="$product->stock_status" :quantity="$product->stock_quantity" />
                            </td>
                            <td data-label="On the site">
                                <form method="POST" action="{{ route('admin.products.visibility.update', $product) }}" class="flex items-center gap-3">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="is_visible" value="{{ $product->isPublished() ? 0 : 1 }}">
                                    @if ($product->isPublished())
                                        <span class="badge badge-soft">Visible</span>
                                        <button type="submit" class="link-underline text-xs text-muted hover:text-ink" aria-label="Hide {{ $product->name }} from shoppers">Hide</button>
                                    @else
                                        <span class="badge bg-line text-muted">Hidden</span>
                                        <button type="submit" class="link-underline text-xs text-muted hover:text-ink" aria-label="Show {{ $product->name }} to shoppers">Show</button>
                                    @endif
                                </form>
                            </td>
                            <td class="md:text-right">
                                <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-outline btn-sm w-full md:w-auto">Edit</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <x-storefront.pagination :paginator="$products" />
    @endif
</x-layouts.admin>
