<?php

namespace App\Enums;

/**
 * How a shopper receives a promotion.
 */
enum PromotionTrigger: string
{
    /** A public code the shopper types in the bag. */
    case Code = 'code';

    /** Applied in the bag without any code. */
    case Automatic = 'automatic';

    /** A personal single-use code issued to each account at its first sign-in. */
    case Welcome = 'welcome';

    public function label(): string
    {
        return match ($this) {
            self::Code => 'Promo code',
            self::Automatic => 'Automatic offer',
            self::Welcome => 'Welcome offer',
        };
    }
}
