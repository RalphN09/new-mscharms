<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __invoke(Product $product): View
    {
        abort_unless($product->isPublished(), 404);

        $product->load('category');

        return view('products.show', [
            'product' => $product,
            'collection' => collect(config('storefront.collections'))->firstWhere('name', $product->collection),
            'related' => $product->related(),
        ]);
    }
}
