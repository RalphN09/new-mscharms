<?php

namespace App\Support;

use Illuminate\Support\Number;

/**
 * Formats integer cents for display. Shared by <x-storefront.price> and plain-text messages.
 */
class Money
{
    /**
     * Accepted format for typed dollar amounts: digits, optional thousands commas, up to 2 decimals.
     */
    public const DOLLARS_PATTERN = '/^\$?\s*\d{1,3}(,?\d{3})*(\.\d{1,2})?$/';

    /**
     * "$1,390" for whole dollars, "$12.50" otherwise.
     */
    public static function format(int $cents): string
    {
        return Number::currency($cents / 100, in: 'USD', precision: $cents % 100 === 0 ? 0 : 2);
    }

    /**
     * Parse a dollar amount typed by a person ("50", "12.5", "1,250.00") into cents, without floats.
     * Callers validate the format first with DOLLARS_PATTERN.
     */
    public static function toCents(string $dollars): int
    {
        [$whole, $fraction] = array_pad(explode('.', str_replace([',', '$', ' '], '', $dollars), 2), 2, '');

        return ((int) $whole) * 100 + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }

    /**
     * Cents as a plain dollar string for form fields: 5000 -> "50", 1250 -> "12.50".
     */
    public static function toDollars(int $cents): string
    {
        return $cents % 100 === 0 ? (string) intdiv($cents, 100) : sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
    }
}
