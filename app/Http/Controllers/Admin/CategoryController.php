<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\DeleteCategory;
use App\Actions\Admin\MoveCategory;
use App\Actions\Admin\SaveCategory;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CategoryController extends AdminController
{
    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => Category::query()->withCount('products')->orderBy('position')->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.form', ['category' => new Category]);
    }

    public function store(CategoryRequest $request, SaveCategory $saveCategory): RedirectResponse
    {
        $category = $saveCategory->handle(null, $request->validated('name'), $request->validated('description'), $request->file('photo'));

        return to_route('admin.categories.index')->with('status', "“{$category->name}” was added.");
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', ['category' => $category]);
    }

    public function update(CategoryRequest $request, Category $category, SaveCategory $saveCategory): RedirectResponse
    {
        $saveCategory->handle($category, $request->validated('name'), $request->validated('description'), $request->file('photo'));

        return to_route('admin.categories.index')->with('status', "“{$category->name}” was saved.");
    }

    public function move(Request $request, Category $category, MoveCategory $moveCategory): RedirectResponse
    {
        Gate::authorize('admin');

        $moveCategory->handle($category, $request->input('direction') === 'up' ? 'up' : 'down');

        return to_route('admin.categories.index');
    }

    public function destroy(Category $category, DeleteCategory $deleteCategory): RedirectResponse
    {
        $deleteCategory->handle($category);

        return to_route('admin.categories.index')->with('status', "“{$category->name}” was deleted.");
    }
}
