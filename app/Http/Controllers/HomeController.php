<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $piecesPerCollection = Product::query()
            ->published()
            ->whereNotNull('collection')
            ->selectRaw('collection, count(*) as pieces')
            ->groupBy('collection')
            ->pluck('pieces', 'collection');

        $collections = collect(config('storefront.collections'))
            ->map(fn (array $collection): array => [
                ...$collection,
                'pieces' => (int) $piecesPerCollection->get($collection['name'], 0),
            ])
            ->all();

        return view('home', [
            'collections' => $collections,
            'products' => Product::query()->published()->latest('published_at')->limit(8)->get(),
            'categories' => Category::query()->orderBy('position')->get(),
        ]);
    }
}
