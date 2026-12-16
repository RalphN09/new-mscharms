<?php

namespace App\Enums;

/**
 * Where an order is, derived from its timestamps by Order::status(); never stored.
 * Cash on delivery: the cash is collected when the order is delivered.
 */
enum OrderStatus: string
{
    case Placed = 'placed';
    case Confirmed = 'confirmed';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    /**
     * Label for the admin.
     */
    public function label(): string
    {
        return match ($this) {
            self::Placed => 'New, to confirm',
            self::Confirmed => 'Confirmed, to send',
            self::Shipped => 'Out for delivery',
            self::Delivered => 'Delivered, cash collected',
            self::Cancelled => 'Cancelled',
        };
    }

    /**
     * Label for the customer's account page.
     */
    public function customerLabel(): string
    {
        return match ($this) {
            self::Placed => 'Received',
            self::Confirmed => 'Confirmed',
            self::Shipped => 'Out for delivery',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
        };
    }

    /**
     * Whether an order in this status may move to $next. Orders only move forward one step,
     * and can be cancelled until they are delivered.
     */
    public function canMoveTo(self $next): bool
    {
        return match ($next) {
            self::Confirmed => $this === self::Placed,
            self::Shipped => $this === self::Confirmed,
            self::Delivered => $this === self::Shipped,
            self::Cancelled => in_array($this, [self::Placed, self::Confirmed, self::Shipped], true),
            self::Placed => false,
        };
    }

    /**
     * The timestamp column that records reaching this status.
     */
    public function timestampColumn(): string
    {
        return match ($this) {
            self::Placed => 'placed_at',
            self::Confirmed => 'confirmed_at',
            self::Shipped => 'shipped_at',
            self::Delivered => 'delivered_at',
            self::Cancelled => 'cancelled_at',
        };
    }
}
