<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A link the admin types for a button: a page of this site ("/collections",
 * "/gifts?price=under-1000"), an anchor on the same page ("#new-arrivals") or a full
 * http(s) address. Anything else, such as "javascript:" or "//other-site", is refused.
 * Shown through href() so site paths keep working when the app lives in a sub-folder.
 */
class SafeLink implements ValidationRule
{
    private const PATTERN = '~^(/(?![/\\\\])\S*|#[\w-]*|https?://[^\s/$.?#][^\s]*)$~i';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::isSafe($value)) {
            $fail('Enter a page of the site starting with “/” (e.g. /collections) or a full address starting with https://.');
        }
    }

    public static function isSafe(string $link): bool
    {
        return preg_match(self::PATTERN, trim($link)) === 1;
    }

    /**
     * The href for a stored link: site paths become full URLs, anything unsafe becomes "#".
     */
    public static function href(?string $link): string
    {
        if ($link === null || $link === '' || ! self::isSafe($link)) {
            return '#';
        }

        return str_starts_with($link, '/') ? url($link) : $link;
    }
}
