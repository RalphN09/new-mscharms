<?php

namespace App\Support\Promotions;

/**
 * What the bag shows: the single discount applied (if any), plus a message
 * about the code the shopper entered when it could not be used.
 */
final readonly class BagDiscount
{
    public function __construct(
        public ?PromotionResult $applied = null,
        public ?string $codeMessage = null,
    ) {}

    public function amount(): int
    {
        return $this->applied?->discount ?? 0;
    }
}
