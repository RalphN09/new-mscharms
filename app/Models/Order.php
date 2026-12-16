<?php

namespace App\Models;

use App\Enums\Governorate;
use App\Enums\OrderStatus;
use App\Rules\LebaneseMobile;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A placed order, paid in cash on delivery inside Lebanon. Money is in cents and
 * total = subtotal − discount + delivery_fee + gift_wrap_fee. The status is derived from the timestamps.
 * Created by App\Actions\PlaceOrder; the admin moves it along (UpdateOrderStatus).
 */
#[Fillable([
    'reference', 'user_id', 'email', 'customer_name', 'phone',
    'governorate', 'district', 'city', 'street', 'building', 'floor', 'apartment', 'landmark', 'delivery_notes',
    'subtotal', 'discount', 'delivery_fee', 'gift_wrap_fee', 'total', 'payment_method', 'promotion_id', 'promo_code',
    'placed_at', 'confirmed_at', 'paid_at', 'shipped_at', 'delivered_at', 'cancelled_at',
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
            $this->confirmed_at !== null => OrderStatus::Confirmed,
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
            OrderStatus::Confirmed => $query->whereNull('delivered_at')->whereNull('shipped_at')->whereNotNull('confirmed_at'),
            OrderStatus::Placed => $query->whereNull('delivered_at')->whereNull('shipped_at')->whereNull('confirmed_at'),
        };
    }

    /**
     * The delivery address as lines, most specific first.
     *
     * @return list<string>
     */
    public function addressLines(): array
    {
        $building = collect([
            $this->building,
            filled($this->floor) ? "Floor {$this->floor}" : null,
            filled($this->apartment) ? "Apt {$this->apartment}" : null,
        ])->filter()->implode(', ');

        return array_values(array_filter([
            $building,
            $this->street,
            filled($this->landmark) ? "Near {$this->landmark}" : null,
            collect([$this->city, $this->district !== $this->city ? $this->district : null, $this->governorate?->label()])->filter()->unique()->implode(', '),
        ], 'filled'));
    }

    /**
     * The phone as people read it: +961 70 123 456.
     */
    public function displayPhone(): string
    {
        return LebaneseMobile::format($this->phone);
    }

    /**
     * A WhatsApp chat with the customer.
     */
    public function whatsappUrl(): string
    {
        return 'https://wa.me/'.ltrim($this->phone, '+');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subtotal' => 'integer',
            'discount' => 'integer',
            'delivery_fee' => 'integer',
            'gift_wrap_fee' => 'integer',
            'total' => 'integer',
            'governorate' => Governorate::class,
            'placed_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'paid_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }
}
