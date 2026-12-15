<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\View\View;

class CategoryController extends Controller
{
    /**
     * Products shown per page of a category listing.
     */
    public const PER_PAGE = 24;

    public function __invoke(Category $category): View
    {
        return view('categories.show', [
            'category' => $category,
            'categories' => Category::query()->orderBy('position')->get(),
            'products' => $category->products()
                ->published()
                ->latest('published_at')
                ->latest('id')
                ->paginate(self::PER_PAGE),
        ]);
    }
}
