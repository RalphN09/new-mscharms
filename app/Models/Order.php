<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A placed order. Money is in cents; the status is derived from the timestamps.
 * Created by checkout (not built yet); the admin only reads them.
 */
#[Fillable([
    'reference', 'user_id', 'email', 'customer_name', 'subtotal', 'discount', 'total',
    'promotion_id', 'promo_code', 'placed_at', 'paid_at', 'shipped_at', 'delivered_at', 'cancelled_at',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Promotion, $this>
     */
    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class);
    }

    public function status(): OrderStatus
    {
        return match (true) {
            $this->cancelled_at !== null => OrderStatus::Cancelled,
            $this->delivered_at !== null => OrderStatus::Delivered,
            $this->shipped_at !== null => OrderStatus::Shipped,
            $this->paid_at !== null => OrderStatus::Paid,
            default => OrderStatus::Placed,
        };
    }

    /**
     * Orders currently in the given status, mirroring status() in SQL.
     *
     * @param  Builder<Order>  $query
     */
    #[Scope]
    protected function inStatus(Builder $query, OrderStatus $status): void
    {
        $query->when($status !== OrderStatus::Cancelled, fn (Builder $query) => $query->whereNull('cancelled_at'));

        match ($status) {
            OrderStatus::Cancelled => $query->whereNotNull('cancelled_at'),
            OrderStatus::Delivered => $query->whereNotNull('delivered_at'),
            OrderStatus::Shipped => $query->whereNull('delivered_at')->whereNotNull('shipped_at'),
            OrderStatus::Paid => $query->whereNull('delivered_at')->whereNull('shipped_at')->whereNotNull('paid_at'),
            OrderStatus::Placed => $query->whereNull('delivered_at')->whereNull('shipped_at')->whereNull('paid_at'),
        };
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subtotal' => 'integer',
            'discount' => 'integer',
            'total' => 'integer',
            'placed_at' => 'datetime',
            'paid_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }
}
