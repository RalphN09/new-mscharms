<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A Lebanese mobile number, the way people type it: "03 123 456", "70123456",
 * "+961 70 123 456" or "00961 3 123456". Numbers are stored normalized as +961…
 * (normalize()) and shown as "+961 70 123 456" (format()). Landlines are refused:
 * couriers call or WhatsApp the customer.
 */
class LebaneseMobile implements ValidationRule
{
    /**
     * National mobile numbers without the leading 0: 3 + 6 digits, or 70/71/76/78/79/81 + 6 digits.
     */
    private const NATIONAL_PATTERN = '/^(3\d{6}|(70|71|76|78|79|81)\d{6})$/';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || self::normalize($value) === null) {
            $fail('Enter a Lebanese mobile number, e.g. 70 123 456 or 03 123 456.');
        }
    }

    /**
     * The number as +961…, or null when it is not a Lebanese mobile.
     */
    public static function normalize(string $number): ?string
    {
        $trimmed = trim($number);

        if (preg_match('/^\+?[\d\s().-]+$/', $trimmed) !== 1) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $trimmed);

        foreach (['00961', '961'] as $prefix) {
            if (str_starts_with($digits, $prefix) && strlen($digits) - strlen($prefix) >= 7) {
                $digits = substr($digits, strlen($prefix));

                break;
            }
        }

        $national = ltrim($digits, '0');

        return preg_match(self::NATIONAL_PATTERN, $national) === 1 ? '+961'.$national : null;
    }

    /**
     * "+96170123456" as "+961 70 123 456", "+9613123456" as "+961 3 123 456".
     * Anything else is returned unchanged.
     */
    public static function format(string $number): string
    {
        if (preg_match('/^\+961(3|\d{2})(\d{3})(\d{3})$/', $number, $parts) !== 1) {
            return $number;
        }

        return "+961 {$parts[1]} {$parts[2]} {$parts[3]}";
    }
}
