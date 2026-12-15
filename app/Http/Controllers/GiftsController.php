<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GiftsController extends Controller
{
    /**
     * Products shown per page of the gifts listing.
     */
    public const PER_PAGE = 24;

    /**
     * Every published piece, optionally narrowed to one of the configured price ranges.
     */
    public function __invoke(Request $request): View
    {
        /** @var array<string, array{label: string, min: ?int, max: ?int}> $priceRanges */
        $priceRanges = config('storefront.price_ranges');
        $selectedRange = $request->query('price');

        if ($selectedRange !== null && ! (is_string($selectedRange) && array_key_exists($selectedRange, $priceRanges))) {
            abort(404);
        }

        $range = $priceRanges[$selectedRange] ?? ['min' => null, 'max' => null];

        return view('gifts', [
            'priceRanges' => $priceRanges,
            'selectedRange' => $selectedRange,
            'products' => Product::query()
                ->published()
                ->when($range['min'], fn (Builder $query, int $min) => $query->where('price', '>=', $min))
                ->when($range['max'], fn (Builder $query, int $max) => $query->where('price', '<', $max))
                ->latest('published_at')
                ->latest('id')
                ->paginate(self::PER_PAGE)
                ->withQueryString(),
        ]);
    }
}
