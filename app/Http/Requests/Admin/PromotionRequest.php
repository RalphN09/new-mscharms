<?php

namespace App\Http\Requests\Admin;

use App\Enums\DiscountType;
use App\Enums\PromotionDisplay;
use App\Enums\PromotionScope;
use App\Enums\PromotionTrigger;
use App\Models\Promotion;
use App\Support\Money;
use App\Support\Promotions\WelcomeOffer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * The admin promotion form. Amounts are typed in dollars (or whole percent) and converted
 * in promotionAttributes(). The trigger is chosen once, on create: switching a welcome offer
 * to a public code would turn every issued personal code into an unlimited one.
 */
class PromotionRequest extends FormRequest
{
    public const CODE_MAX_LENGTH = 30;

    public function authorize(): bool
    {
        return Gate::allows('admin');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $promotion = $this->route('promotion');
        $needsCode = in_array($this->trigger(), [PromotionTrigger::Code, PromotionTrigger::Welcome], true);
        $isPercentage = $this->input('discount_type') === DiscountType::Percentage->value;

        return [
            'name' => ['required', 'string', 'max:100'],
            'trigger' => $promotion ? ['exclude'] : ['required', Rule::enum(PromotionTrigger::class)],
            'code' => $needsCode
                ? [
                    'required', 'string', 'max:'.self::CODE_MAX_LENGTH, 'regex:/^[A-Z0-9][A-Z0-9-]*$/',
                    Rule::unique('promotions', 'code')->ignore($promotion),
                    Rule::unique('user_promotion_codes', 'code'),
                ]
                : ['exclude'],
            'discount_type' => ['required', Rule::enum(DiscountType::class)],
            'discount_value' => ['required', 'string', $isPercentage ? 'regex:/^\d{1,3}$/' : 'regex:'.Money::DOLLARS_PATTERN],
            'scope' => ['required', Rule::enum(PromotionScope::class)],
            'product_ids' => ['array', Rule::requiredIf($this->input('scope') === PromotionScope::Products->value)],
            'product_ids.*' => ['integer', Rule::exists('products', 'id')],
            'category_ids' => ['array', Rule::requiredIf($this->input('scope') === PromotionScope::Categories->value)],
            'category_ids.*' => ['integer', Rule::exists('categories', 'id')],
            'display' => ['required', Rule::enum(PromotionDisplay::class)],
            'popup_title' => ['nullable', 'string', 'max:120'],
            'popup_message' => ['nullable', 'string', 'max:300'],
            'minimum_subtotal' => ['nullable', 'string', 'regex:'.Money::DOLLARS_PATTERN],
            'exclude_sale_items' => ['boolean'],
            'show_on_product_pages' => ['boolean'],
            'usage_limit' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'usage_limit_per_user' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Give the promotion a name.',
            'trigger.required' => 'Choose how shoppers get the discount.',
            'code.required' => $this->trigger() === PromotionTrigger::Welcome ? 'Enter the start of the personal codes, e.g. WELCOME.' : 'Enter the code shoppers will type.',
            'code.regex' => 'Use only letters, numbers and dashes, starting with a letter or number.',
            'code.max' => 'Keep the code to '.self::CODE_MAX_LENGTH.' characters or fewer.',
            'code.unique' => 'Another promotion or a customer’s personal code already uses this code.',
            'discount_type.required' => 'Choose a percentage or a fixed amount.',
            'discount_value.required' => 'Enter how much to take off.',
            'discount_value.regex' => $this->input('discount_type') === DiscountType::Percentage->value
                ? 'Enter a whole percentage, e.g. 15.'
                : 'Enter the amount in dollars, e.g. 50 or 12.50.',
            'product_ids.required' => 'Choose at least one product.',
            'category_ids.required' => 'Choose at least one category.',
            'minimum_subtotal.regex' => 'Enter the minimum spend in dollars, e.g. 250.',
            'usage_limit.integer' => 'Enter a whole number, or leave it empty for no limit.',
            'usage_limit.min' => 'The limit must be at least 1, or leave it empty for no limit.',
            'usage_limit_per_user.integer' => 'Enter a whole number, or leave it empty for no limit.',
            'usage_limit_per_user.min' => 'The limit must be at least 1, or leave it empty for no limit.',
            'starts_at.date' => 'Enter a valid start date.',
            'ends_at.date' => 'Enter a valid end date.',
            'ends_at.after' => 'The end must be after the start.',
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

                $value = $this->discountValue();

                if ($this->discountType() === DiscountType::Percentage && ($value < 1 || $value > 100)) {
                    $validator->errors()->add('discount_value', 'The percentage must be between 1 and 100.');
                }

                if ($this->discountType() === DiscountType::Fixed && $value < 1) {
                    $validator->errors()->add('discount_value', 'The amount must be more than $0.');
                }

                if ($this->trigger() === PromotionTrigger::Welcome && $this->boolean('is_active') && ($running = app(WelcomeOffer::class)->switchedOnOtherThan($this->route('promotion')))) {
                    $validator->errors()->add('is_active', "Only one welcome offer can be switched on at a time. Pause “{$running->name}” first, or save this one paused.");
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => filled($this->input('code')) ? mb_strtoupper(trim((string) $this->input('code'))) : null,
            'exclude_sale_items' => $this->boolean('exclude_sale_items'),
            'show_on_product_pages' => $this->boolean('show_on_product_pages'),
            'is_active' => $this->boolean('is_active'),
            'product_ids' => array_values(array_filter((array) $this->input('product_ids', []), 'filled')),
            'category_ids' => array_values(array_filter((array) $this->input('category_ids', []), 'filled')),
        ]);
    }

    /**
     * The promotion's trigger: fixed once created, otherwise the one chosen in the form.
     */
    public function trigger(): ?PromotionTrigger
    {
        $promotion = $this->route('promotion');

        return $promotion instanceof Promotion
            ? $promotion->trigger
            : PromotionTrigger::tryFrom((string) $this->input('trigger'));
    }

    /**
     * Column values, with money in cents. Welcome offers are personal, so they are never
     * advertised on product pages, and always greet the new account with a pop-up.
     *
     * @return array<string, mixed>
     */
    public function promotionAttributes(): array
    {
        $trigger = $this->trigger();
        $isWelcome = $trigger === PromotionTrigger::Welcome;
        $display = $isWelcome ? PromotionDisplay::Popup : PromotionDisplay::from($this->validated('display'));
        $showsPopup = $display === PromotionDisplay::Popup;

        return [
            'name' => $this->validated('name'),
            ...($this->route('promotion') ? [] : ['trigger' => $trigger]),
            'code' => $trigger === PromotionTrigger::Automatic ? null : $this->validated('code'),
            'discount_type' => $this->discountType(),
            'discount_value' => $this->discountValue(),
            'scope' => PromotionScope::from($this->validated('scope')),
            'display' => $display,
            'popup_title' => $showsPopup ? $this->validated('popup_title') : null,
            'popup_message' => $showsPopup ? $this->validated('popup_message') : null,
            'minimum_subtotal' => filled($this->validated('minimum_subtotal')) ? Money::toCents($this->validated('minimum_subtotal')) : null,
            'exclude_sale_items' => (bool) $this->validated('exclude_sale_items'),
            'show_on_product_pages' => ! $isWelcome && $this->validated('show_on_product_pages'),
            'usage_limit' => $this->validated('usage_limit') !== null ? (int) $this->validated('usage_limit') : null,
            'usage_limit_per_user' => $this->validated('usage_limit_per_user') !== null ? (int) $this->validated('usage_limit_per_user') : null,
            'starts_at' => $this->validated('starts_at') ?: null,
            'ends_at' => $this->validated('ends_at') ?: null,
            'is_active' => (bool) $this->validated('is_active'),
        ];
    }

    /**
     * Products the promotion targets; empty unless the scope is "Selected products".
     *
     * @return list<int>
     */
    public function productIds(): array
    {
        return $this->validated('scope') === PromotionScope::Products->value
            ? array_values(array_unique(array_map('intval', $this->validated('product_ids', []))))
            : [];
    }

    /**
     * Categories the promotion targets; empty unless the scope is "Selected categories".
     *
     * @return list<int>
     */
    public function categoryIds(): array
    {
        return $this->validated('scope') === PromotionScope::Categories->value
            ? array_values(array_unique(array_map('intval', $this->validated('category_ids', []))))
            : [];
    }

    private function discountType(): DiscountType
    {
        return DiscountType::from((string) $this->input('discount_type'));
    }

    /**
     * Whole percent, or cents for a fixed amount.
     */
    private function discountValue(): int
    {
        $value = (string) $this->input('discount_value');

        return $this->discountType() === DiscountType::Percentage ? (int) $value : Money::toCents($value);
    }
}
