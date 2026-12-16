<?php

namespace App\Actions\Admin;

use App\Models\Promotion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Create a promotion (pass null) or update one, with the products or categories it targets.
 */
class SavePromotion
{
    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<int>  $productIds
     * @param  list<int>  $categoryIds
     */
    public function handle(?Promotion $promotion, array $attributes, array $productIds, array $categoryIds): Promotion
    {
        Gate::authorize('admin');

        $promotion ??= new Promotion;

        DB::transaction(function () use ($promotion, $attributes, $productIds, $categoryIds): void {
            $promotion->fill($attributes)->save();
            $promotion->products()->sync($productIds);
            $promotion->categories()->sync($categoryIds);
        });

        return $promotion;
    }
}
