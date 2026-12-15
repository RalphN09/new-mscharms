{{--
    Inline stock editor: Set to / Add / Remove, a number and Save. Posts to admin.products.stock.update
    and returns to the same page. The hidden expected_quantity lets the server refuse a "Set" made
    from a stale page. Errors come back in this row's own bag (UpdateStock::errorBag).
    <x-admin.stock-form :product="$product" />
--}}
@use('App\Actions\Admin\UpdateStock')
@use('App\Enums\StockChange')

@props(['product'])

@php
    $bag = $errors->getBag(UpdateStock::errorBag($product));
    $error = $bag->first('quantity') ?: $bag->first('change') ?: $bag->first('expected_quantity');
    $change = $error ? old('change', StockChange::Set->value) : StockChange::Set->value;
    $quantity = $error ? old('quantity', $product->stock_quantity) : $product->stock_quantity;
    $id = 'stock-'.$product->id;
@endphp

<form method="POST" action="{{ route('admin.products.stock.update', $product) }}" class="flex flex-col gap-1.5">
    @csrf
    @method('PATCH')
    <input type="hidden" name="expected_quantity" value="{{ $product->stock_quantity }}">

    <div class="flex items-center gap-2">
        <label for="{{ $id }}-change" class="sr-only">How to change stock for {{ $product->name }}</label>
        <select id="{{ $id }}-change" name="change" class="field w-auto px-2 py-1.5">
            @foreach (StockChange::cases() as $case)
                <option value="{{ $case->value }}" @selected($change === $case->value)>{{ $case->label() }}</option>
            @endforeach
        </select>

        <label for="{{ $id }}" class="sr-only">Quantity for {{ $product->name }}</label>
        <input
            id="{{ $id }}"
            name="quantity"
            type="number"
            min="0"
            max="{{ UpdateStock::MAX_QUANTITY }}"
            inputmode="numeric"
            value="{{ $quantity }}"
            class="field w-20 px-2 py-1.5 text-right tabular-nums"
            required
            @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        >
        <button type="submit" class="btn btn-outline btn-sm">Save</button>
    </div>

    @if ($error)
        <p id="{{ $id }}-error" class="field-error" role="alert">{{ $error }}</p>
    @endif
</form>
