<?php

namespace App\Actions\Admin;

use App\Enums\StockChange;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * The only place that changes a piece's stock after it is created. "Only N left" and "Sold out"
 * follow from `stock_quantity` on the storefront, so nothing else needs updating.
 */
class UpdateStock
{
    public const MAX_QUANTITY = 65535;

    /**
     * Apply the change to the row as it is now, locked for the length of the transaction so
     * concurrent saves run one after another. A "Set" is refused when the stock no longer matches
     * what the admin was looking at; "Add" and "Remove" are relative and apply to the current count.
     *
     * @return array{from: int, to: int}
     *
     * @throws ValidationException when the page was stale or the result would leave 0–65,535
     */
    public function handle(Product $product, StockChange $change, int $quantity, int $expectedQuantity): array
    {
        Gate::authorize('admin');

        return DB::transaction(function () use ($product, $change, $quantity, $expectedQuantity): array {
            $current = Product::query()->lockForUpdate()->findOrFail($product->getKey())->stock_quantity;

            if ($change === StockChange::Set && $current !== $expectedQuantity) {
                $this->refuse($product, "Stock for “{$product->name}” changed to {$current} since this page loaded. Check it and try again.");
            }

            $new = $change->apply($current, $quantity);

            if ($new < 0) {
                $this->refuse($product, "Only {$current} in stock, so {$quantity} can’t be removed.");
            }

            if ($new > self::MAX_QUANTITY) {
                $this->refuse($product, 'Stock cannot be above 65,535.');
            }

            $product->update(['stock_quantity' => $new]);

            return ['from' => $current, 'to' => $new];
        });
    }

    /**
     * The error bag each row of the stock page reads its own message from.
     */
    public static function errorBag(Product $product): string
    {
        return 'stock-'.$product->getKey();
    }

    private function refuse(Product $product, string $message): never
    {
        throw ValidationException::withMessages(['quantity' => $message])->errorBag(self::errorBag($product));
    }
}
