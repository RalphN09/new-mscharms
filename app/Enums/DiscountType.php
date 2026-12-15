<?php

namespace App\Enums;

enum DiscountType: string
{
    /** `discount_value` is a whole percentage, 1 to 100. */
    case Percentage = 'percentage';

    /** `discount_value` is an amount in cents. */
    case Fixed = 'fixed';

    public function label(): string
    {
        return match ($this) {
            self::Percentage => 'Percentage off',
            self::Fixed => 'Fixed amount off',
        };
    }
}
