<?php

namespace App\Http\Requests\Admin;

use App\Actions\Admin\UpdateStock;
use App\Enums\StockChange;
use App\Models\Product;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StockRequest extends FormRequest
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
        return [
            'change' => ['required', Rule::enum(StockChange::class)],
            'quantity' => ['required', 'integer', $this->input('change') === StockChange::Set->value ? 'min:0' : 'min:1', 'max:'.UpdateStock::MAX_QUANTITY],
            'expected_quantity' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $isSet = $this->input('change') === StockChange::Set->value;

        return [
            'change.required' => 'Choose whether to set, add or remove stock.',
            'change.enum' => 'Choose whether to set, add or remove stock.',
            'quantity.required' => $isSet ? 'Enter how many are in stock (0 if none).' : 'Enter how many to add or remove.',
            'quantity.integer' => 'Stock must be a whole number.',
            'quantity.min' => $isSet ? 'Stock cannot be below 0.' : 'Enter at least 1 to add or remove.',
            'quantity.max' => 'Stock cannot be above 65,535.',
            'expected_quantity.*' => 'This page is out of date. Reload it and try again.',
        ];
    }

    public function change(): StockChange
    {
        return StockChange::from($this->validated('change'));
    }

    protected function prepareForValidation(): void
    {
        $product = $this->route('product');

        if ($product instanceof Product) {
            $this->errorBag = UpdateStock::errorBag($product);
        }
    }
}
