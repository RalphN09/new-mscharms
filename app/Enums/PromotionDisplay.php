<?php

namespace App\Enums;

/**
 * Where shoppers learn about a promotion.
 */
enum PromotionDisplay: string
{
    /** Only usable from the promo code field in the bag. */
    case Checkout = 'checkout';

    /** Also announced in a storefront pop-up. */
    case Popup = 'popup';

    public function label(): string
    {
        return match ($this) {
            self::Checkout => 'Checkout field only',
            self::Popup => 'Pop-up announcement',
        };
    }
}
