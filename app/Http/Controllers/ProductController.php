<?php

namespace App\Http\Controllers;

use App\Support\SampleCatalog;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __invoke(SampleCatalog $catalog, string $slug): View
    {
        $product = $catalog->findProduct($slug);

        abort_if($product === null, 404);

        return view('products.show', [
            'product' => $product,
            'category' => $catalog->findCategory($product['category']),
            'collection' => $catalog->findCollection($product['collection']),
            'related' => $catalog->relatedTo($product),
        ]);
    }
}
