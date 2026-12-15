<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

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
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:65535'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'stock_quantity.required' => 'Enter how many are in stock (0 if none).',
            'stock_quantity.integer' => 'Stock must be a whole number.',
            'stock_quantity.min' => 'Stock cannot be below 0.',
            'stock_quantity.max' => 'Stock cannot be above 65,535.',
        ];
    }
}
