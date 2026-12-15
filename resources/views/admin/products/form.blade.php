@php
    use App\Support\Money;

    /**
     * @var \App\Models\Product $product
     * @var \Illuminate\Support\Collection<int, \App\Models\Category> $categories
     * @var \Illuminate\Support\Collection<int, string> $collections
     */
    $isEditing = $product->exists;
    $title = $isEditing ? $product->name : 'Add a product';

    $photos = old('photos', $product->images ?? []);
    $photos = array_values(array_filter((array) $photos, fn ($photo) => is_string($photo) && in_array($photo, $product->images ?? [], true)));

    $sizes = array_values((array) old('sizes', $product->sizes ?? []));
    $details = old('details', collect($product->details ?? [])->map(fn ($value, $label) => ['label' => $label, 'value' => $value])->values()->all());
    $details = array_values((array) $details);

    $isVisible = (bool) old('is_visible', $isEditing ? $product->isPublished() : true);
    $section = 'flex flex-col gap-5 border border-line bg-canvas p-5 md:p-6';
@endphp

<x-layouts.admin :title="$title">
    <nav aria-label="Breadcrumb">
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.products.index') }}">Products</a></li>
            <li aria-current="page" class="text-ink">{{ $title }}</li>
        </ol>
    </nav>

    <x-admin.page-header :title="$title">
        @if ($isEditing && $product->isPublished())
            <a href="{{ route('products.show', $product) }}" target="_blank" rel="noopener" class="btn btn-outline">
                View on the site <x-icon name="external" class="size-4" />
            </a>
        @endif
    </x-admin.page-header>

    @if ($errors->isNotEmpty())
        <p class="flex items-center gap-3 border border-sale bg-canvas px-4 py-3 text-sm text-sale" role="alert">
            <x-icon name="warning" class="size-5" />
            Some details need fixing. They are marked in red below.
        </p>
    @endif

    <form
        method="POST"
        action="{{ $isEditing ? route('admin.products.update', $product) : route('admin.products.store') }}"
        enctype="multipart/form-data"
        class="flex flex-col gap-6"
        novalidate
    >
        @csrf
        @if ($isEditing)
            @method('PUT')
        @endif

        {{-- Photos --}}
        <section class="{{ $section }}" aria-labelledby="photos-title" data-photo-manager>
            <div class="flex flex-col gap-1">
                <h2 id="photos-title" class="eyebrow">Photos</h2>
                <p class="text-sm text-muted">The first photo is the main one shown in the shop. Use the arrows to change the order.</p>
            </div>

            <ul class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4" data-photo-list>
                @foreach ($photos as $index => $photo)
                    <li class="flex flex-col gap-2" data-photo>
                        <div class="relative aspect-product overflow-hidden bg-surface">
                            <x-storefront.image :photo="$photo" alt="" :widths="[400]" sizes="200px" class="size-full" />
                            <span class="badge badge-soft absolute top-2 left-2" data-photo-main @if ($index !== 0) hidden @endif>Main photo</span>
                        </div>
                        <input type="hidden" name="photos[]" value="{{ $photo }}">
                        <div class="flex items-center justify-between gap-1">
                            <div class="flex gap-1">
                                <button type="button" class="btn btn-outline btn-sm px-2" data-photo-move="up" aria-label="Move photo earlier"><x-icon name="chevron-left" class="size-4" /></button>
                                <button type="button" class="btn btn-outline btn-sm px-2" data-photo-move="down" aria-label="Move photo later"><x-icon name="chevron-left" class="size-4 rotate-180" /></button>
                            </div>
                            <button type="button" class="btn btn-outline btn-sm px-2 text-sale" data-photo-remove aria-label="Remove photo"><x-icon name="trash" class="size-4" /></button>
                        </div>
                    </li>
                @endforeach
            </ul>

            <div>
                <label for="new_photos" class="flex cursor-pointer flex-col items-center gap-2 border border-dashed border-line-strong bg-surface px-4 py-8 text-center transition-colors hover:border-primary">
                    <x-icon name="upload" class="size-7 text-accent" />
                    <span class="text-sm font-medium">Add photos</span>
                    <span class="text-xs text-muted">From your computer, phone or tablet. JPG, PNG or WebP, up to 10 MB each.</span>
                </label>
                <input
                    id="new_photos"
                    name="new_photos[]"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    multiple
                    class="sr-only"
                    data-photo-input
                    @error('new_photos') aria-invalid="true" @enderror
                >
                <ul class="mt-4 grid grid-cols-2 gap-4 empty:hidden sm:grid-cols-3 lg:grid-cols-4" data-photo-previews aria-live="polite"></ul>
                @error('new_photos')
                    <p class="field-error">{{ $message }}</p>
                @enderror
                @foreach ($errors->get('new_photos.*') as $messages)
                    <p class="field-error">{{ $messages[0] }}</p>
                @endforeach
            </div>
        </section>

        {{-- About the piece --}}
        <section class="{{ $section }}" aria-labelledby="about-title">
            <h2 id="about-title" class="eyebrow">About the piece</h2>

            <x-storefront.text-field name="name" label="Name" :value="old('name', $product->name)" required maxlength="255" placeholder="e.g. Perla Drop Earrings" />

            <div class="grid gap-5 md:grid-cols-2">
                <div>
                    <label for="category_id" class="field-label">Category</label>
                    <select id="category_id" name="category_id" class="field" @error('category_id') aria-invalid="true" @enderror>
                        <option value="">Choose a category</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((int) old('category_id', $product->category_id) === $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="collection" class="field-label">Collection (optional)</label>
                    <select id="collection" name="collection" class="field">
                        <option value="">None</option>
                        @foreach ($collections as $collection)
                            <option value="{{ $collection }}" @selected(old('collection', $product->collection) === $collection)>{{ $collection }}</option>
                        @endforeach
                    </select>
                    @error('collection')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <x-storefront.text-field name="summary" label="Short summary" :value="old('summary', $product->summary)" required maxlength="255" hint="One line, shown under the name, e.g. “Freshwater pearls on 18k gold hooks.”" />

            <x-admin.textarea name="description" label="Description" :value="old('description', $product->description)" rows="6" maxlength="5000" />
        </section>

        {{-- Price and stock --}}
        <section class="{{ $section }}" aria-labelledby="price-title">
            <h2 id="price-title" class="eyebrow">Price &amp; stock</h2>

            <div class="grid gap-5 md:grid-cols-3">
                <x-storefront.text-field
                    name="price"
                    label="Price ($)"
                    :value="old('price', $product->price !== null ? Money::toDollars($product->price) : null)"
                    inputmode="decimal"
                    required
                    placeholder="e.g. 1250"
                />
                <x-storefront.text-field
                    name="compare_at_price"
                    label="Original price ($), optional"
                    :value="old('compare_at_price', $product->compare_at_price ? Money::toDollars($product->compare_at_price) : null)"
                    inputmode="decimal"
                    hint="Fill this in to show the piece on sale: it appears crossed out next to the price."
                />
                @if ($isEditing)
                    {{-- Stock changes only on the stock page, so this form can never put back an old number. --}}
                    <div>
                        <p class="field-label">In stock</p>
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            <span class="tabular-nums font-medium">{{ $product->stock_quantity }}</span>
                            <x-storefront.stock-status :status="$product->stock_status" :quantity="$product->stock_quantity" />
                            <a href="{{ route('admin.stock.index', ['q' => $product->sku]) }}" class="link text-sm">Change stock</a>
                        </div>
                    </div>
                @else
                    <x-storefront.text-field
                        name="stock_quantity"
                        type="number"
                        min="0"
                        max="65535"
                        inputmode="numeric"
                        label="How many in stock"
                        :value="old('stock_quantity', $product->stock_quantity)"
                        required
                        :hint="'Shoppers see “Only N left” at '.config('storefront.low_stock_threshold').' or fewer, and “Sold out” at 0. Change it later on the stock page.'"
                    />
                @endif
            </div>

            <x-storefront.text-field name="sku" label="Product code (SKU)" :value="old('sku', $product->sku)" required maxlength="32" class="field max-w-xs uppercase" hint="Your own reference code, e.g. MC-EAR-014. Letters, numbers and dashes." />
        </section>

        {{-- Details and sizes --}}
        <section class="{{ $section }}" aria-labelledby="details-title">
            <h2 id="details-title" class="eyebrow">Details &amp; sizes</h2>

            <fieldset class="flex flex-col gap-3" data-rows>
                <legend class="field-label">Details (optional)</legend>
                <p class="-mt-1 text-xs text-muted">Shown as a list on the product page, e.g. Metal: 18k gold.</p>
                <ul class="flex flex-col gap-3" data-rows-list>
                    @foreach ($details as $index => $row)
                        <li class="grid grid-cols-[minmax(0,2fr)_minmax(0,3fr)_auto] gap-2" data-row>
                            <input type="text" name="details[{{ $index }}][label]" value="{{ $row['label'] ?? '' }}" class="field" placeholder="e.g. Metal" aria-label="Detail name" maxlength="60">
                            <input type="text" name="details[{{ $index }}][value]" value="{{ $row['value'] ?? '' }}" class="field" placeholder="e.g. 18k yellow gold" aria-label="Detail value" maxlength="255">
                            <button type="button" class="btn btn-outline btn-icon" data-row-remove aria-label="Remove this detail"><x-icon name="trash" class="size-4" /></button>
                        </li>
                    @endforeach
                </ul>
                <template data-row-template>
                    <li class="grid grid-cols-[minmax(0,2fr)_minmax(0,3fr)_auto] gap-2" data-row>
                        <input type="text" name="details[__INDEX__][label]" class="field" placeholder="e.g. Metal" aria-label="Detail name" maxlength="60">
                        <input type="text" name="details[__INDEX__][value]" class="field" placeholder="e.g. 18k yellow gold" aria-label="Detail value" maxlength="255">
                        <button type="button" class="btn btn-outline btn-icon" data-row-remove aria-label="Remove this detail"><x-icon name="trash" class="size-4" /></button>
                    </li>
                </template>
                <button type="button" class="btn btn-outline btn-sm self-start" data-row-add><x-icon name="plus" class="size-4" /> Add a detail</button>
            </fieldset>

            <fieldset class="flex flex-col gap-3" data-rows>
                <legend class="field-label">Sizes (optional)</legend>
                <p class="-mt-1 text-xs text-muted">For rings or bracelets, e.g. 5, 6, 7. Shoppers pick one when adding to their bag. Stock is counted for the piece, not per size.</p>
                <ul class="flex flex-wrap gap-3" data-rows-list>
                    @foreach ($sizes as $index => $size)
                        <li class="flex gap-2" data-row>
                            <input type="text" name="sizes[{{ $index }}]" value="{{ $size }}" class="field w-28" aria-label="Size" maxlength="40">
                            <button type="button" class="btn btn-outline btn-icon" data-row-remove aria-label="Remove this size"><x-icon name="trash" class="size-4" /></button>
                        </li>
                    @endforeach
                </ul>
                <template data-row-template>
                    <li class="flex gap-2" data-row>
                        <input type="text" name="sizes[__INDEX__]" class="field w-28" aria-label="Size" maxlength="40">
                        <button type="button" class="btn btn-outline btn-icon" data-row-remove aria-label="Remove this size"><x-icon name="trash" class="size-4" /></button>
                    </li>
                </template>
                <button type="button" class="btn btn-outline btn-sm self-start" data-row-add><x-icon name="plus" class="size-4" /> Add a size</button>
            </fieldset>
        </section>

        {{-- Visibility --}}
        <section class="{{ $section }}" aria-labelledby="visibility-title">
            <h2 id="visibility-title" class="eyebrow">On the site</h2>
            <label class="flex cursor-pointer items-start gap-3 text-sm">
                <input type="hidden" name="is_visible" value="0">
                <input type="checkbox" name="is_visible" value="1" class="mt-0.5 size-5 accent-primary" @checked($isVisible)>
                <span>
                    <span class="font-medium">Visible to shoppers</span>
                    <span class="block text-xs text-muted">Untick to hide the piece without deleting it. Hidden pieces disappear from the shop, search and bags.</span>
                </span>
            </label>
        </section>

        <div class="sticky bottom-0 -mx-4 flex flex-wrap items-center gap-4 border-t border-line bg-surface/95 px-4 py-4 backdrop-blur md:-mx-0 md:px-0">
            <button type="submit" class="btn btn-primary btn-lg">{{ $isEditing ? 'Save changes' : 'Add product' }}</button>
            <a href="{{ route('admin.products.index') }}" class="link-underline text-sm">Cancel</a>
        </div>
    </form>
</x-layouts.admin>
