<?php

namespace App\Enums;

/**
 * How an admin changes a piece's stock: type the new total, or add / remove a number of pieces.
 */
enum StockChange: string
{
    case Set = 'set';
    case Add = 'add';
    case Remove = 'remove';

    public function label(): string
    {
        return match ($this) {
            self::Set => 'Set to',
            self::Add => 'Add',
            self::Remove => 'Remove',
        };
    }

    /**
     * The stock after applying this change to the current quantity. May fall outside the allowed range.
     */
    public function apply(int $current, int $quantity): int
    {
        return match ($this) {
            self::Set => $quantity,
            self::Add => $current + $quantity,
            self::Remove => $current - $quantity,
        };
    }
}
