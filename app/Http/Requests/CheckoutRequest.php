<?php

namespace App\Http\Requests;

use App\Enums\Governorate;
use App\Rules\LebaneseMobile;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Who to call and where to deliver. The city is one of the governorate's listed cities
 * (config/lebanon.php), or OTHER_CITY with the area typed in `city_other`.
 */
class CheckoutRequest extends FormRequest
{
    /**
     * Value of the "Other, not listed" choice in the city list.
     */
    public const OTHER_CITY = '__other';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30', new LebaneseMobile],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'governorate' => [
                'required',
                Rule::enum(Governorate::class),
                Rule::exists('delivery_zones', 'governorate')->where('is_active', true),
            ],
            'city' => ['required', 'string', 'max:100'],
            'city_other' => ['nullable', 'required_if:city,'.self::OTHER_CITY, 'string', 'max:100'],
            'street' => ['required', 'string', 'max:255'],
            'building' => ['required', 'string', 'max:100'],
            'floor' => ['nullable', 'string', 'max:20'],
            'apartment' => ['nullable', 'string', 'max:20'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'delivery_notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'customer_name.required' => 'Enter the name of the person receiving the order.',
            'phone.required' => 'Enter a mobile number so the courier can reach you.',
            'email.email' => 'Enter a valid email address, or leave it empty.',
            'governorate.required' => 'Choose your governorate.',
            'governorate.exists' => 'We don’t deliver to this governorate at the moment.',
            'city.required' => 'Choose your city or area.',
            'city_other.required_if' => 'Type the name of your city, town or area.',
            'street.required' => 'Enter the street or neighbourhood.',
            'building.required' => 'Enter the building name or number.',
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || $this->input('city') === self::OTHER_CITY) {
                    return;
                }

                $governorate = Governorate::from($this->input('governorate'));

                if ($governorate->districtOf($this->input('city')) === null) {
                    $validator->errors()->add('city', "Choose a city or area in {$governorate->label()}, or pick “Other”.");
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(collect($this->only([
            'customer_name', 'phone', 'email', 'city', 'city_other', 'street', 'building', 'floor', 'apartment', 'landmark', 'delivery_notes',
        ]))->map(fn (mixed $value): mixed => is_string($value) ? (trim($value) === '' ? null : trim($value)) : $value)->all());
    }

    /**
     * The order's contact and address columns: phone as +961…, email lowercased, and the
     * district looked up from the city (null for a city typed under "Other").
     *
     * @return array<string, ?string>
     */
    public function orderDetails(): array
    {
        $governorate = Governorate::from($this->validated('governorate'));
        $isOther = $this->validated('city') === self::OTHER_CITY;
        $city = $isOther ? $this->validated('city_other') : $this->validated('city');

        return [
            'customer_name' => $this->validated('customer_name'),
            'phone' => LebaneseMobile::normalize($this->validated('phone')),
            'email' => filled($this->validated('email')) ? mb_strtolower($this->validated('email')) : null,
            'governorate' => $governorate->value,
            'district' => $isOther ? null : $governorate->districtOf($city),
            'city' => $city,
            'street' => $this->validated('street'),
            'building' => $this->validated('building'),
            'floor' => $this->validated('floor'),
            'apartment' => $this->validated('apartment'),
            'landmark' => $this->validated('landmark'),
            'delivery_notes' => $this->validated('delivery_notes'),
        ];
    }
}
