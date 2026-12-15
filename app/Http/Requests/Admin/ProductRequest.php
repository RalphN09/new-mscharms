<?php

namespace App\Http\Requests\Admin;

use App\Actions\Admin\UpdateStock;
use App\Models\Product;
use App\Support\ImageUploader;
use App\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * The admin product form. Prices are typed in dollars and converted to cents in
 * productAttributes(). Photos: `photos[]` lists the current photos to keep, in order;
 * `new_photos[]` are uploads added after them.
 */
class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('admin');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $product = $this->route('product');

        return [
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'collection' => ['nullable', 'string', Rule::in(collect(config('storefront.collections'))->pluck('name'))],
            'summary' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'price' => ['required', 'string', 'regex:'.Money::DOLLARS_PATTERN],
            'compare_at_price' => ['nullable', 'string', 'regex:'.Money::DOLLARS_PATTERN],
            'sku' => ['required', 'string', 'max:32', 'regex:/^[A-Za-z0-9-]+$/', Rule::unique('products', 'sku')->ignore($product)],
            // Only the starting stock: after that it changes on the stock page (UpdateStock), so a stale form can't undo it.
            'stock_quantity' => $product ? ['exclude'] : ['required', 'integer', 'min:0', 'max:'.UpdateStock::MAX_QUANTITY],
            'sizes' => ['array', 'max:20'],
            'sizes.*' => ['nullable', 'string', 'max:40'],
            'details' => ['array', 'max:20'],
            'details.*.label' => ['nullable', 'string', 'max:60'],
            'details.*.value' => ['nullable', 'string', 'max:255'],
            'photos' => ['array'],
            'photos.*' => ['string'],
            'new_photos' => ['array', 'max:10'],
            'new_photos.*' => ImageUploader::rules(),
            'is_visible' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Give the piece a name.',
            'category_id.required' => 'Choose a category.',
            'summary.required' => 'Write a one-line summary.',
            'description.required' => 'Write a description.',
            'price.required' => 'Enter a price.',
            'price.regex' => 'Enter the price in dollars, e.g. 1250 or 1,250.50.',
            'compare_at_price.regex' => 'Enter the original price in dollars, e.g. 1500.',
            'sku.required' => 'Enter a product code.',
            'sku.unique' => 'Another piece already uses this product code.',
            'sku.regex' => 'Use only letters, numbers and dashes.',
            'stock_quantity.required' => 'Enter how many are in stock (0 if none).',
            'stock_quantity.integer' => 'Stock must be a whole number.',
            'stock_quantity.min' => 'Stock cannot be below 0.',
            'stock_quantity.max' => 'Stock cannot be above 65,535.',
            'new_photos.*.image' => 'Each photo must be a picture file.',
            'new_photos.*.mimes' => 'Photos must be JPG, PNG or WebP.',
            'new_photos.*.max' => 'Each photo must be 10 MB or smaller.',
            'new_photos.max' => 'Add up to 10 photos at a time.',
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if ($this->filled('compare_at_price') && Money::toCents($this->input('compare_at_price')) <= Money::toCents($this->input('price'))) {
                    $validator->errors()->add('compare_at_price', 'The original price must be higher than the price, or leave it empty.');
                }

                if ($this->keptPhotos() === [] && $this->newPhotos() === []) {
                    $validator->errors()->add('new_photos', 'Add at least one photo.');
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_visible' => $this->boolean('is_visible'),
            'sku' => mb_strtoupper(trim((string) $this->input('sku'))),
        ]);
    }

    /**
     * Column values, with money in cents and empty rows dropped.
     *
     * @return array<string, mixed>
     */
    public function productAttributes(): array
    {
        $sizes = collect($this->validated('sizes', []))->map(fn (?string $size): string => trim((string) $size))->filter()->values()->all();

        $details = collect($this->validated('details', []))
            ->filter(fn (array $row): bool => filled($row['label'] ?? null) && filled($row['value'] ?? null))
            ->mapWithKeys(fn (array $row): array => [trim($row['label']) => trim($row['value'])])
            ->all();

        return [
            'name' => $this->validated('name'),
            'category_id' => (int) $this->validated('category_id'),
            'collection' => $this->validated('collection') ?: null,
            'summary' => $this->validated('summary'),
            'description' => $this->validated('description'),
            'price' => Money::toCents($this->validated('price')),
            'compare_at_price' => filled($this->validated('compare_at_price')) ? Money::toCents($this->validated('compare_at_price')) : null,
            'sku' => $this->validated('sku'),
            ...($this->route('product') ? [] : ['stock_quantity' => (int) $this->validated('stock_quantity')]),
            'sizes' => $sizes ?: null,
            'details' => $details ?: null,
        ];
    }

    public function isVisible(): bool
    {
        return (bool) $this->validated('is_visible');
    }

    /**
     * Current photos to keep, in the chosen order. Only values the product already has
     * are accepted, so a form can never point at arbitrary files.
     *
     * @return list<string>
     */
    public function keptPhotos(): array
    {
        $product = $this->route('product');
        $current = $product instanceof Product ? $product->images : [];

        return collect((array) $this->input('photos', []))
            ->filter(fn (mixed $photo): bool => is_string($photo) && in_array($photo, $current, true))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return list<UploadedFile>
     */
    public function newPhotos(): array
    {
        return array_values(array_filter((array) $this->file('new_photos', []), fn (mixed $file): bool => $file instanceof UploadedFile));
    }
}
