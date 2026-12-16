@php
    use App\Enums\DiscountType;
    use App\Enums\PromotionDisplay;
    use App\Enums\PromotionScope;
    use App\Enums\PromotionTrigger;
    use App\Http\Requests\Admin\PromotionRequest;
    use App\Support\Money;

    /**
     * @var \App\Models\Promotion $promotion
     * @var \Illuminate\Database\Eloquent\Collection<int, \App\Models\Category> $categories
     * @var \Illuminate\Database\Eloquent\Collection<int, \App\Models\Product> $products
     */
    $isEditing = $promotion->exists;
    $title = $isEditing ? $promotion->name : 'Add a promotion';

    $trigger = $isEditing ? $promotion->trigger : (PromotionTrigger::tryFrom((string) old('trigger')) ?? $promotion->trigger);
    $discountType = old('discount_type', $promotion->discount_type?->value);
    $discountValue = old('discount_value', match (true) {
        $promotion->discount_value === null => null,
        $promotion->discount_type === DiscountType::Fixed => Money::toDollars($promotion->discount_value),
        default => (string) $promotion->discount_value,
    });
    $scope = old('scope', $promotion->scope?->value);
    $display = old('display', $promotion->display?->value);
    $productIds = array_map('intval', (array) old('product_ids', $isEditing ? $promotion->products->pluck('id')->all() : []));
    $categoryIds = array_map('intval', (array) old('category_ids', $isEditing ? $promotion->categories->pluck('id')->all() : []));

    $triggerHints = [
        PromotionTrigger::Code->value => 'One code anyone can type in their bag, e.g. SUMMER15.',
        PromotionTrigger::Automatic->value => 'No code: the discount applies in the bag on its own when the conditions are met.',
        PromotionTrigger::Welcome->value => 'Each new account gets its own single-use code when it first signs in.',
    ];

    $section = 'flex flex-col gap-5 border border-line bg-canvas p-5 md:p-6';
    $choice = 'flex cursor-pointer items-start gap-3 border border-line p-4 text-sm transition-colors hover:border-line-strong has-checked:border-primary has-checked:bg-surface';
    $checkbox = 'mt-0.5 size-5 shrink-0 accent-primary';
    $pickList = 'flex max-h-96 flex-col overflow-y-auto border border-line';
    $pickItem = 'flex items-center gap-3 border-b border-line px-3 py-2 text-sm last:border-b-0 hover:bg-surface has-checked:bg-surface';
    $pickPhoto = 'size-12 shrink-0 overflow-hidden bg-surface';
@endphp

<x-layouts.admin :title="$title">
    <nav aria-label="Breadcrumb">
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.promotions.index') }}">Promotions</a></li>
            <li aria-current="page" class="text-ink">{{ $title }}</li>
        </ol>
    </nav>

    <x-admin.page-header :title="$title">
        @if ($isEditing)
            <span class="text-sm text-muted">
                Used on {{ $promotion->redemptions_count }} {{ Str::plural('order', $promotion->redemptions_count) }}
                @if ($promotion->trigger === PromotionTrigger::Welcome)
                    · {{ $promotion->user_codes_count }} personal {{ Str::plural('code', $promotion->user_codes_count) }} issued
                @endif
            </span>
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
        action="{{ $isEditing ? route('admin.promotions.update', $promotion) : route('admin.promotions.store') }}"
        class="flex max-w-3xl flex-col gap-6"
        novalidate
    >
        @csrf
        @if ($isEditing)
            @method('PUT')
        @endif

        {{-- How shoppers get it --}}
        <section class="{{ $section }}" aria-labelledby="basics-title">
            <h2 id="basics-title" class="eyebrow">The promotion</h2>

            <x-storefront.text-field name="name" label="Name" :value="old('name', $promotion->name)" required maxlength="100" placeholder="e.g. Summer sale" hint="For you; shoppers see it in their bag next to the discount." />

            @if ($isEditing)
                {{-- Fixed once created; the hidden field only drives which fields are shown. --}}
                <input type="hidden" name="trigger" value="{{ $trigger->value }}">
                <div>
                    <p class="field-label">Type</p>
                    <p class="text-sm"><span class="font-medium">{{ $trigger->label() }}</span> <span class="text-muted">· {{ $triggerHints[$trigger->value] }}</span></p>
                    <p class="mt-1.5 text-xs text-muted">The type cannot be changed. To offer a different kind of discount, add a new promotion.</p>
                </div>
            @else
                <fieldset>
                    <legend class="field-label">Type</legend>
                    <div class="grid gap-3 md:grid-cols-3">
                        @foreach (PromotionTrigger::cases() as $case)
                            <label class="{{ $choice }}">
                                <input type="radio" name="trigger" value="{{ $case->value }}" class="{{ $checkbox }}" @checked($trigger === $case)>
                                <span>
                                    <span class="font-medium">{{ $case === PromotionTrigger::Automatic ? 'Automatic discount' : $case->label() }}</span>
                                    <span class="mt-0.5 block text-xs text-muted">{{ $triggerHints[$case->value] }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('trigger')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </fieldset>
            @endif

            <div data-show-when="trigger=code,welcome">
                <x-storefront.text-field
                    name="code"
                    label="Code"
                    :value="old('code', $promotion->code)"
                    :maxlength="PromotionRequest::CODE_MAX_LENGTH"
                    class="field max-w-xs uppercase tracking-nav"
                    placeholder="e.g. SUMMER15"
                    autocomplete="off"
                    hint="Letters, numbers and dashes; capitals don't matter to shoppers. For a welcome offer this is the start of each personal code, e.g. WELCOME becomes WELCOME-7F3K9Q."
                />
            </div>
        </section>

        {{-- How much --}}
        <section class="{{ $section }}" aria-labelledby="discount-title">
            <h2 id="discount-title" class="eyebrow">Discount</h2>

            <div class="grid gap-5 md:grid-cols-2">
                <div>
                    <label for="discount_type" class="field-label">Kind of discount</label>
                    <select id="discount_type" name="discount_type" class="field" @error('discount_type') aria-invalid="true" @enderror>
                        @foreach (DiscountType::cases() as $case)
                            <option value="{{ $case->value }}" @selected($discountType === $case->value)>{{ $case === DiscountType::Percentage ? 'Percentage off (%)' : 'Fixed amount off ($)' }}</option>
                        @endforeach
                    </select>
                    @error('discount_type')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>
                <x-storefront.text-field
                    name="discount_value"
                    label="How much off"
                    :value="$discountValue"
                    inputmode="decimal"
                    required
                    placeholder="e.g. 15"
                    hint="A whole percentage such as 15, or a dollar amount such as 50."
                />
            </div>

            <div class="grid gap-5 md:grid-cols-2">
                <x-storefront.text-field
                    name="minimum_subtotal"
                    label="Minimum spend ($), optional"
                    :value="old('minimum_subtotal', $promotion->minimum_subtotal ? Money::toDollars($promotion->minimum_subtotal) : null)"
                    inputmode="decimal"
                    placeholder="e.g. 250"
                    hint="The bag total before the discount must reach this."
                />
            </div>

            <label class="flex cursor-pointer items-start gap-3 text-sm">
                <input type="hidden" name="exclude_sale_items" value="0">
                <input type="checkbox" name="exclude_sale_items" value="1" class="{{ $checkbox }}" @checked(old('exclude_sale_items', $promotion->exclude_sale_items))>
                <span>
                    <span class="font-medium">Not on pieces already on sale</span>
                    <span class="block text-xs text-muted">Pieces with an original price shown crossed out don't get this discount.</span>
                </span>
            </label>
        </section>

        {{-- On what --}}
        <section class="{{ $section }}" aria-labelledby="scope-title">
            <h2 id="scope-title" class="eyebrow">Applies to</h2>

            <fieldset>
                <legend class="sr-only">Which pieces get the discount</legend>
                <div class="grid gap-3 md:grid-cols-3">
                    @foreach (PromotionScope::cases() as $case)
                        <label class="{{ $choice }}">
                            <input type="radio" name="scope" value="{{ $case->value }}" class="{{ $checkbox }}" @checked($scope === $case->value)>
                            <span class="font-medium">{{ $case->label() }}</span>
                        </label>
                    @endforeach
                </div>
                @error('scope')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </fieldset>

            <fieldset class="flex flex-col gap-3" data-show-when="scope=products">
                <legend class="field-label">Products</legend>
                <p class="-mt-1 text-xs text-muted">Only these pieces are discounted; the rest of the bag is charged in full. Click a photo to see it larger.</p>
                @if ($products->isEmpty())
                    <p class="text-sm text-muted">There are no products yet.</p>
                @else
                    <div class="flex flex-col gap-3" data-pick="product|products">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center" data-pick-tools hidden>
                            <div class="relative grow">
                                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-5 -translate-y-1/2 text-muted" />
                                <input type="search" class="field pl-10" placeholder="Search by name, code or category" aria-label="Search products" autocomplete="off" data-pick-search>
                            </div>
                            <select class="field sm:w-52" aria-label="Filter products by category" data-pick-category>
                                <option value="">All categories</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                            <label class="flex shrink-0 cursor-pointer items-center gap-2 text-sm">
                                <input type="checkbox" class="size-4 accent-primary" data-pick-selected-only>
                                Selected only
                            </label>
                        </div>
                        <p class="text-xs text-muted" aria-live="polite" data-pick-count></p>
                        <ul class="{{ $pickList }}">
                            @foreach ($products as $product)
                                @php
                                    $photo = $product->images[0] ?? null;
                                @endphp
                                <li
                                    class="{{ $pickItem }}"
                                    data-pick-item
                                    data-search="{{ Str::lower($product->name.' '.$product->sku.' '.$product->category?->name) }}"
                                    data-category="{{ $product->category_id }}"
                                >
                                    <input type="checkbox" id="product-pick-{{ $product->id }}" name="product_ids[]" value="{{ $product->id }}" class="size-4 shrink-0 accent-primary" @checked(in_array($product->id, $productIds, true))>
                                    @if ($photo)
                                        <button type="button" class="{{ $pickPhoto }} cursor-zoom-in transition-opacity hover:opacity-80 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary" aria-label="See a larger photo of {{ $product->name }}" data-lightbox-open data-lightbox-caption="{{ $product->name }}">
                                            <x-storefront.image :photo="$photo" alt="" :widths="[120, 1200]" sizes="48px" class="size-full" />
                                        </button>
                                    @else
                                        <span class="{{ $pickPhoto }} grid place-items-center text-muted"><x-icon name="image" class="size-5" /></span>
                                    @endif
                                    <label for="product-pick-{{ $product->id }}" class="flex min-w-0 grow cursor-pointer flex-col self-stretch justify-center">
                                        <span class="truncate">{{ $product->name }}</span>
                                        <span class="text-xs text-muted">{{ $product->sku }} · {{ $product->category?->name }}{{ $product->isPublished() ? '' : ' · hidden' }}</span>
                                    </label>
                                </li>
                            @endforeach
                        </ul>
                        <p class="text-sm text-muted" hidden data-pick-empty>No products match. Try another word or category.</p>
                    </div>
                @endif
                @error('product_ids')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </fieldset>

            <fieldset class="flex flex-col gap-3" data-show-when="scope=categories">
                <legend class="field-label">Categories</legend>
                <p class="-mt-1 text-xs text-muted">Every piece in these categories is discounted, including pieces added to them later. Click a photo to see it larger.</p>
                @if ($categories->isEmpty())
                    <p class="text-sm text-muted">There are no categories yet.</p>
                @else
                    <div class="flex flex-col gap-3" data-pick="category|categories">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center" data-pick-tools hidden>
                            <div class="relative grow">
                                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-5 -translate-y-1/2 text-muted" />
                                <input type="search" class="field pl-10" placeholder="Search categories" aria-label="Search categories" autocomplete="off" data-pick-search>
                            </div>
                            <label class="flex shrink-0 cursor-pointer items-center gap-2 text-sm">
                                <input type="checkbox" class="size-4 accent-primary" data-pick-selected-only>
                                Selected only
                            </label>
                        </div>
                        <p class="text-xs text-muted" aria-live="polite" data-pick-count></p>
                        <ul class="{{ $pickList }}">
                            @foreach ($categories as $category)
                                <li class="{{ $pickItem }}" data-pick-item data-search="{{ Str::lower($category->name) }}">
                                    <input type="checkbox" id="category-pick-{{ $category->id }}" name="category_ids[]" value="{{ $category->id }}" class="size-4 shrink-0 accent-primary" @checked(in_array($category->id, $categoryIds, true))>
                                    @if ($category->image)
                                        <button type="button" class="{{ $pickPhoto }} cursor-zoom-in transition-opacity hover:opacity-80 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary" aria-label="See a larger photo of {{ $category->name }}" data-lightbox-open data-lightbox-caption="{{ $category->name }}">
                                            <x-storefront.image :photo="$category->image" alt="" :widths="[120, 1200]" sizes="48px" class="size-full" />
                                        </button>
                                    @else
                                        <span class="{{ $pickPhoto }} grid place-items-center text-muted"><x-icon name="image" class="size-5" /></span>
                                    @endif
                                    <label for="category-pick-{{ $category->id }}" class="flex min-w-0 grow cursor-pointer items-center self-stretch">{{ $category->name }}</label>
                                </li>
                            @endforeach
                        </ul>
                        <p class="text-sm text-muted" hidden data-pick-empty>No categories match.</p>
                    </div>
                @endif
                @error('category_ids')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </fieldset>
        </section>

        {{-- Where shoppers see it --}}
        <section class="{{ $section }}" aria-labelledby="display-title">
            <h2 id="display-title" class="eyebrow">Telling shoppers</h2>

            <div data-show-when="trigger=code,automatic" class="flex flex-col gap-5">
                <div>
                    <label for="display" class="field-label">Announce it</label>
                    <select id="display" name="display" class="field max-w-md" @error('display') aria-invalid="true" @enderror>
                        @foreach (PromotionDisplay::cases() as $case)
                            <option value="{{ $case->value }}" @selected($display === $case->value)>{{ $case === PromotionDisplay::Popup ? 'Pop-up when shoppers visit the store' : 'No announcement' }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1.5 text-xs text-muted">The pop-up shows the newest switched-on promotion that uses it, once per shopper.</p>
                    @error('display')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <label class="flex cursor-pointer items-start gap-3 text-sm">
                    <input type="hidden" name="show_on_product_pages" value="0">
                    <input type="checkbox" name="show_on_product_pages" value="1" class="{{ $checkbox }}" @checked(old('show_on_product_pages', $promotion->show_on_product_pages))>
                    <span>
                        <span class="font-medium">Mention it on product pages</span>
                        <span class="block text-xs text-muted">Pieces it applies to show the saving under their price.</span>
                    </span>
                </label>
            </div>

            <p class="text-sm text-muted" data-show-when="trigger=welcome">A welcome offer greets each new account with a pop-up showing its personal code. You can word the pop-up below.</p>

            <div class="flex flex-col gap-5" data-show-when="display=popup|trigger=welcome">
                <x-storefront.text-field name="popup_title" label="Pop-up heading (optional)" :value="old('popup_title', $promotion->popup_title)" maxlength="120" placeholder="e.g. A gift for your first piece" />
                <x-admin.textarea name="popup_message" label="Pop-up message (optional)" :value="old('popup_message', $promotion->popup_message)" rows="2" maxlength="300" />
            </div>
        </section>

        {{-- Limits and dates --}}
        <section class="{{ $section }}" aria-labelledby="limits-title">
            <h2 id="limits-title" class="eyebrow">Limits &amp; dates</h2>

            <div class="grid gap-5 md:grid-cols-2">
                <x-storefront.text-field
                    name="usage_limit"
                    type="number"
                    min="1"
                    inputmode="numeric"
                    label="Total uses, optional"
                    :value="old('usage_limit', $promotion->usage_limit)"
                    hint="Stops after this many orders. Empty means no limit."
                />
                <x-storefront.text-field
                    name="usage_limit_per_user"
                    type="number"
                    min="1"
                    inputmode="numeric"
                    label="Uses per customer, optional"
                    :value="old('usage_limit_per_user', $promotion->usage_limit_per_user)"
                    hint="Shoppers must be signed in to use it when this is set."
                />
                <x-storefront.text-field
                    name="starts_at"
                    type="datetime-local"
                    label="Starts, optional"
                    :value="old('starts_at', $promotion->starts_at?->format('Y-m-d\TH:i'))"
                    hint="Empty means it starts as soon as it is switched on. Times are in UTC."
                />
                <x-storefront.text-field
                    name="ends_at"
                    type="datetime-local"
                    label="Ends, optional"
                    :value="old('ends_at', $promotion->ends_at?->format('Y-m-d\TH:i'))"
                    hint="Empty means it runs until you pause it."
                />
            </div>
        </section>

        <section class="{{ $section }}" aria-labelledby="status-title">
            <h2 id="status-title" class="eyebrow">Switched on</h2>
            <label class="flex cursor-pointer items-start gap-3 text-sm">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" class="{{ $checkbox }}" @checked(old('is_active', $promotion->is_active)) @error('is_active') aria-invalid="true" @enderror>
                <span>
                    <span class="font-medium">Shoppers can use it</span>
                    <span class="block text-xs text-muted">Untick to pause it without deleting it. It still only works between its dates.</span>
                </span>
            </label>
            @error('is_active')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </section>

        <div class="sticky bottom-0 -mx-4 flex flex-wrap items-center gap-4 border-t border-line bg-surface/95 px-4 py-4 backdrop-blur md:-mx-0 md:px-0">
            <button type="submit" class="btn btn-primary btn-lg">{{ $isEditing ? 'Save changes' : 'Add promotion' }}</button>
            <a href="{{ route('admin.promotions.index') }}" class="link-underline text-sm">Cancel</a>
        </div>
    </form>

    <x-admin.photo-lightbox />
</x-layouts.admin>
