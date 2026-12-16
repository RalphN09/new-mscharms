<?php

namespace App\Http\Requests\Admin;

use App\Enums\Governorate;
use App\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

/**
 * The delivery page: one row per governorate, `zones[<governorate>][fee|free_over|estimate|is_active]`,
 * plus gift wrapping (`gift_wrap_enabled`, `gift_wrap_fee` per piece).
 * Amounts are typed in dollars and converted to cents in zoneAttributes().
 */
class DeliveryZonesRequest extends FormRequest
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
        return collect(Governorate::cases())
            ->flatMap(fn (Governorate $governorate): array => [
                "zones.{$governorate->value}.fee" => ['required', 'string', 'regex:'.Money::DOLLARS_PATTERN],
                "zones.{$governorate->value}.free_over" => ['nullable', 'string', 'regex:'.Money::DOLLARS_PATTERN],
                "zones.{$governorate->value}.estimate" => ['nullable', 'string', 'max:60'],
                "zones.{$governorate->value}.is_active" => ['boolean'],
            ])
            ->merge([
                'gift_wrap_enabled' => ['boolean'],
                'gift_wrap_fee' => ['required', 'string', 'regex:'.Money::DOLLARS_PATTERN],
            ])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return collect(Governorate::cases())
            ->flatMap(fn (Governorate $governorate): array => [
                "zones.{$governorate->value}.fee.required" => "Enter the fee for {$governorate->label()} (0 for free).",
                "zones.{$governorate->value}.fee.regex" => "Enter the fee for {$governorate->label()} in dollars, e.g. 3 or 4.50.",
                "zones.{$governorate->value}.free_over.regex" => "Enter the free-delivery amount for {$governorate->label()} in dollars, e.g. 100.",
            ])
            ->merge([
                'gift_wrap_fee.required' => 'Enter the gift wrapping price (0 for free).',
                'gift_wrap_fee.regex' => 'Enter the gift wrapping price in dollars, e.g. 5 or 2.50.',
            ])
            ->all();
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $active = collect(Governorate::cases())->filter(fn (Governorate $governorate): bool => $this->boolean("zones.{$governorate->value}.is_active"));

                if ($active->isEmpty()) {
                    $validator->errors()->add('page', 'Keep delivery on for at least one governorate, or shoppers can’t check out.');
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $zones = (array) $this->input('zones', []);

        foreach (Governorate::cases() as $governorate) {
            $zone = (array) ($zones[$governorate->value] ?? []);
            $zone['is_active'] = filter_var($zone['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $zone['free_over'] = filled($zone['free_over'] ?? null) ? trim((string) $zone['free_over']) : null;
            $zone['estimate'] = filled($zone['estimate'] ?? null) ? trim((string) $zone['estimate']) : null;
            $zones[$governorate->value] = $zone;
        }

        $this->merge([
            'zones' => $zones,
            'gift_wrap_enabled' => $this->boolean('gift_wrap_enabled'),
            'gift_wrap_fee' => trim((string) $this->input('gift_wrap_fee', '0')) ?: '0',
        ]);
    }

    /**
     * Column values per governorate, with money in cents.
     *
     * @return array<string, array{fee: int, free_over: ?int, estimate: ?string, is_active: bool}>
     */
    public function zoneAttributes(): array
    {
        return collect(Governorate::cases())
            ->mapWithKeys(function (Governorate $governorate): array {
                $zone = $this->validated("zones.{$governorate->value}");

                return [$governorate->value => [
                    'fee' => Money::toCents($zone['fee']),
                    'free_over' => $zone['free_over'] !== null ? Money::toCents($zone['free_over']) : null,
                    'estimate' => $zone['estimate'],
                    'is_active' => (bool) $zone['is_active'],
                ]];
            })
            ->all();
    }

    public function giftWrapOffered(): bool
    {
        return (bool) $this->validated('gift_wrap_enabled');
    }

    /**
     * Gift wrapping price per piece, in cents.
     */
    public function giftWrapFee(): int
    {
        return Money::toCents($this->validated('gift_wrap_fee'));
    }
}
