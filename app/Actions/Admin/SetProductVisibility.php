<?php

namespace App\Actions\Admin;

use App\Models\Product;
use Illuminate\Support\Facades\Gate;

class SetProductVisibility
{
    /**
     * Show or hide a piece. Showing a hidden piece publishes it now; a piece that is
     * already visible keeps its original date (and its "New" badge timing).
     */
    public function handle(Product $product, bool $visible): Product
    {
        Gate::authorize('admin');

        $product->update([
            'published_at' => $visible ? ($product->isPublished() ? $product->published_at : now()) : null,
        ]);

        return $product;
    }
}
