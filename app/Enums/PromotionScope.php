<?php

namespace App\Enums;

/**
 * Which pieces in the bag a promotion discounts.
 */
enum PromotionScope: string
{
    case Order = 'order';
    case Products = 'products';
    case Categories = 'categories';

    public function label(): string
    {
        return match ($this) {
            self::Order => 'Whole order',
            self::Products => 'Selected products',
            self::Categories => 'Selected collections',
        };
    }
}
