<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('home', [
            'products' => Product::query()->published()->latest('published_at')->limit(8)->get(),
            'categories' => Category::query()
                ->withCount(['products' => fn (Builder $query) => $query->published()])
                ->orderBy('position')
                ->get(),
        ]);
    }
}
