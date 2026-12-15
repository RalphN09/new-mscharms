<?php

namespace App\Enums;

/**
 * Status, always derived from is_active, the schedule and usage; never stored.
 */
enum PromotionStatus: string
{
    case Active = 'active';
    case Scheduled = 'scheduled';
    case Expired = 'expired';
    case UsedUp = 'used_up';
    case Paused = 'paused';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Scheduled => 'Scheduled',
            self::Expired => 'Expired',
            self::UsedUp => 'Used up',
            self::Paused => 'Paused',
        };
    }
}
