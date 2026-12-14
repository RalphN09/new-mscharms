<?php

namespace App\Models;

use App\Enums\StockStatus;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Prices are stored in cents. Stock status and badges are derived, never stored.
 *
 * @property-read StockStatus $stock_status
 * @property-read ?string $badge
 */
#[Fillable([
    'category_id', 'name', 'slug', 'sku', 'collection', 'summary', 'description',
    'details', 'sizes', 'images', 'price', 'compare_at_price', 'stock_quantity', 'published_at',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * Products published within this many days are labelled "New".
     */
    public const NEW_FOR_DAYS = 30;

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Only products that are live on the storefront.
     *
     * @param  Builder<Product>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->published_at->isPast();
    }

    public function isOnSale(): bool
    {
        return $this->compare_at_price !== null && $this->compare_at_price > $this->price;
    }

    public function isNew(): bool
    {
        return $this->isPublished() && $this->published_at->isAfter(now()->subDays(self::NEW_FOR_DAYS));
    }

    /**
     * Published products to suggest alongside this one: same category first,
     * then the same collection, then the newest of the rest.
     *
     * @return Collection<int, Product>
     */
    public function related(int $limit = 4): Collection
    {
        return static::query()
            ->published()
            ->whereKeyNot($this->getKey())
            ->orderByRaw(
                'case when category_id = ? then 0 when collection = ? then 1 else 2 end',
                [$this->category_id, $this->collection],
            )
            ->latest('published_at')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Attribute<StockStatus, never>
     */
    protected function stockStatus(): Attribute
    {
        return Attribute::get(fn (): StockStatus => StockStatus::fromQuantity(
            $this->stock_quantity,
            (int) config('storefront.low_stock_threshold'),
        ));
    }

    /**
     * Card/gallery badge: "Sold out", "Sale", "New" or none, in that order of precedence.
     *
     * @return Attribute<?string, never>
     */
    protected function badge(): Attribute
    {
        return Attribute::get(fn (): ?string => match (true) {
            ! $this->stock_status->isPurchasable() => 'Sold out',
            $this->isOnSale() => 'Sale',
            $this->isNew() => 'New',
            default => null,
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'details' => 'array',
            'sizes' => 'array',
            'images' => 'array',
            'price' => 'integer',
            'compare_at_price' => 'integer',
            'stock_quantity' => 'integer',
            'published_at' => 'datetime',
        ];
    }
}
