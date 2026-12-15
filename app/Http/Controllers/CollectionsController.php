<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class CollectionsController extends Controller
{
    /**
     * The collections page is the index of every category, each with its count of published pieces.
     */
    public function __invoke(): View
    {
        return view('collections', [
            'categories' => Category::query()
                ->withCount(['products' => fn (Builder $query) => $query->published()])
                ->orderBy('position')
                ->get(),
        ]);
    }
}
