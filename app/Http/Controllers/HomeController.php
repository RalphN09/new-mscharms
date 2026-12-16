<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Support\HomePage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(HomePage $homePage): View
    {
        $sections = $homePage->sections();
        $shows = fn (string $key): bool => in_array($key, array_column($sections, 'key'), true);

        return view('home', [
            'sections' => $sections,
            'products' => $shows('new_arrivals')
                ? Product::query()->published()->latest('published_at')->limit(8)->get()
                : collect(),
            'categories' => $shows('collections')
                ? Category::query()
                    ->withCount(['products' => fn (Builder $query) => $query->published()])
                    ->orderBy('position')
                    ->get()
                : collect(),
        ]);
    }
}
