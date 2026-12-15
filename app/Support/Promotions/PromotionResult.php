<?php

namespace App\Support\Promotions;

use App\Models\Promotion;
use App\Models\UserPromotionCode;

/**
 * The outcome of checking one promotion against a bag: either a discount in cents,
 * or the shopper-facing reason it does not apply.
 */
final readonly class PromotionResult
{
    public function __construct(
        public Promotion $promotion,
        public int $discount = 0,
        public ?string $error = null,
        public ?UserPromotionCode $personalCode = null,
    ) {}

    public function applies(): bool
    {
        return $this->error === null && $this->discount > 0;
    }

    /**
     * The code to show next to the discount: the personal code for a welcome offer,
     * the public code, or null for an automatic offer.
     */
    public function code(): ?string
    {
        return $this->personalCode?->code ?? $this->promotion->code;
    }
}
