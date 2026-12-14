<?php

namespace App\Enums;

enum StockStatus: string
{
    case InStock = 'in_stock';
    case LowStock = 'low_stock';
    case OutOfStock = 'out_of_stock';

    /**
     * Short customer-facing label, e.g. "Only 2 left".
     */
    public function label(?int $quantity = null): string
    {
        return match ($this) {
            self::InStock => 'In stock',
            self::LowStock => $quantity ? "Only {$quantity} left" : 'Low stock',
            self::OutOfStock => 'Sold out',
        };
    }

    public function isPurchasable(): bool
    {
        return $this !== self::OutOfStock;
    }
}
