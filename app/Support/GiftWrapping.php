<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Gift wrapping offered in the bag: whether it is offered and its price per wrapped piece
 * (in cents), both edited by the admin on the Delivery page.
 */
class GiftWrapping
{
    /**
     * Longest card note a shopper can write for one piece.
     */
    public const NOTE_MAX_LENGTH = 200;

    public function isOffered(): bool
    {
        return Setting::valueOf('gift_wrap_enabled', '0') === '1';
    }

    public function fee(): int
    {
        return (int) Setting::valueOf('gift_wrap_fee', '0');
    }

    public function update(bool $offered, int $fee): void
    {
        Setting::put('gift_wrap_enabled', $offered ? '1' : '0');
        Setting::put('gift_wrap_fee', (string) $fee);
    }
}
