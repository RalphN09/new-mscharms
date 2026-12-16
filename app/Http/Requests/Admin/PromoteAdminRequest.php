<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Make a customer an admin, by the email of their existing account. Main admin only.
 */
class PromoteAdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('manage-admins');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Enter the email of their account.',
            'email.email' => 'Enter a valid email address.',
        ];
    }
}
