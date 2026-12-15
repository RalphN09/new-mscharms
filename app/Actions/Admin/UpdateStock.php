<?php

namespace App\Actions\Admin;

use App\Models\Product;
use Illuminate\Support\Facades\Gate;

class UpdateStock
{
    /**
     * Set how many are in stock. "Only N left" and "Sold out" follow from it on the storefront.
     */
    public function handle(Product $product, int $quantity): Product
    {
        Gate::authorize('admin');

        $product->update(['stock_quantity' => max(0, $quantity)]);

        return $product;
    }
}
