<?php

namespace App\Enums;

enum StockStatus: string
{
    case InStock = 'in_stock';
    case LowStock = 'low_stock';
    case OutOfStock = 'out_of_stock';

    /**
     * Derive the status from an on-hand quantity.
     */
    public static function fromQuantity(int $quantity, int $lowThreshold): self
    {
        return match (true) {
            $quantity <= 0 => self::OutOfStock,
            $quantity <= $lowThreshold => self::LowStock,
            default => self::InStock,
        };
    }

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
