<?php

namespace App\Models;

use App\Enums\DiscountType;
use App\Enums\PromotionDisplay;
use App\Enums\PromotionScope;
use App\Enums\PromotionStatus;
use App\Enums\PromotionTrigger;
use App\Support\Money;
use Database\Factories\PromotionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A discount the store runs: a public code, an automatic offer, or a welcome offer
 * that issues each new account its own code. Amounts are in cents; status is derived.
 *
 * @property-read ?int $redemptions_count
 */
#[Fillable([
    'name', 'code', 'trigger', 'discount_type', 'discount_value', 'scope', 'display',
    'popup_title', 'popup_message', 'minimum_subtotal', 'exclude_sale_items', 'show_on_product_pages',
    'usage_limit', 'usage_limit_per_user', 'starts_at', 'ends_at', 'is_active',
])]
class Promotion extends Model
{
    /** @use HasFactory<PromotionFactory> */
    use HasFactory;

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    /**
     * @return BelongsToMany<Category, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    /**
     * Personal codes issued by a welcome offer.
     *
     * @return HasMany<UserPromotionCode, $this>
     */
    public function userCodes(): HasMany
    {
        return $this->hasMany(UserPromotionCode::class);
    }

    /**
     * @return HasMany<PromotionRedemption, $this>
     */
    public function redemptions(): HasMany
    {
        return $this->hasMany(PromotionRedemption::class);
    }

    /**
     * Switched on and inside its schedule. Usage limits are checked separately.
     *
     * @param  Builder<Promotion>  $query
     */
    #[Scope]
    protected function live(Builder $query): void
    {
        $query->where('is_active', true)
            ->where(fn (Builder $query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    public function isLive(): bool
    {
        return $this->is_active
            && ($this->starts_at === null || $this->starts_at->isPast())
            && ($this->ends_at === null || $this->ends_at->isFuture());
    }

    public function isUsedUp(): bool
    {
        return $this->usage_limit !== null && $this->redemptionCount() >= $this->usage_limit;
    }

    public function redemptionCount(): int
    {
        return $this->redemptions_count ?? $this->redemptions()->count();
    }

    public function status(): PromotionStatus
    {
        return match (true) {
            ! $this->is_active => PromotionStatus::Paused,
            $this->ends_at !== null && ! $this->ends_at->isFuture() => PromotionStatus::Expired,
            $this->isUsedUp() => PromotionStatus::UsedUp,
            $this->starts_at !== null && $this->starts_at->isFuture() => PromotionStatus::Scheduled,
            default => PromotionStatus::Active,
        };
    }

    /**
     * Short description of the saving: "15% off" or "$50 off".
     */
    public function discountLabel(): string
    {
        return $this->discount_type === DiscountType::Percentage
            ? "{$this->discount_value}% off"
            : Money::format($this->discount_value).' off';
    }

    /**
     * Whether the promotion can discount this product, ignoring the rest of the bag.
     * Needs the products or categories relation loaded for scoped promotions.
     */
    public function covers(Product $product): bool
    {
        return $this->targets($product) && ! ($this->exclude_sale_items && $product->isOnSale());
    }

    /**
     * Whether the product is in the promotion's scope, before the sale-item rule.
     */
    public function targets(Product $product): bool
    {
        return match ($this->scope) {
            PromotionScope::Order => true,
            PromotionScope::Products => $this->products->contains($product),
            PromotionScope::Categories => $this->categories->contains('id', $product->category_id),
        };
    }

    /**
     * Codes are matched case-insensitively, so they are stored trimmed and uppercase.
     *
     * @return Attribute<?string, ?string>
     */
    protected function code(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => filled($value) ? mb_strtoupper(trim($value)) : null);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'trigger' => PromotionTrigger::class,
            'discount_type' => DiscountType::class,
            'discount_value' => 'integer',
            'scope' => PromotionScope::class,
            'display' => PromotionDisplay::class,
            'minimum_subtotal' => 'integer',
            'exclude_sale_items' => 'boolean',
            'show_on_product_pages' => 'boolean',
            'usage_limit' => 'integer',
            'usage_limit_per_user' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
            'times_applied' => 'integer',
        ];
    }
}
