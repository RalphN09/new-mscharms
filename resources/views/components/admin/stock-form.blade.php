{{--
    Inline stock editor: a number box and Save. Posts to admin.products.stock.update and returns to the same page.
    <x-admin.stock-form :product="$product" />
--}}
@props(['product'])

<form method="POST" action="{{ route('admin.products.stock.update', $product) }}" class="flex items-center gap-2">
    @csrf
    @method('PATCH')
    <label for="stock-{{ $product->id }}" class="sr-only">Stock for {{ $product->name }}</label>
    <input
        id="stock-{{ $product->id }}"
        name="stock_quantity"
        type="number"
        min="0"
        max="65535"
        inputmode="numeric"
        value="{{ $product->stock_quantity }}"
        class="field w-20 px-2 py-1.5 text-right tabular-nums"
        required
    >
    <button type="submit" class="btn btn-outline btn-sm">Save</button>
</form>
