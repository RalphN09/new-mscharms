<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\View\View;

class NewArrivalsController extends Controller
{
    /**
     * Products shown per page of the new arrivals listing.
     */
    public const PER_PAGE = 24;

    public function __invoke(): View
    {
        return view('new-arrivals', [
            'products' => Product::query()
                ->published()
                ->latest('published_at')
                ->latest('id')
                ->simplePaginate(self::PER_PAGE),
        ]);
    }
}
