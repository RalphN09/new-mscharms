<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\CreateProduct;
use App\Actions\Admin\SetProductVisibility;
use App\Actions\Admin\UpdateProduct;
use App\Http\Requests\Admin\ProductRequest;
use App\Http\Requests\Admin\ProductVisibilityRequest;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin product list and form. Routes are behind `can:admin`; requests and actions check it again.
 */
class ProductController extends AdminController
{
    public const PER_PAGE = 25;

    /**
     * Status filter values => labels.
     */
    public const STATUSES = [
        'visible' => 'Visible on site',
        'hidden' => 'Hidden',
        'low' => 'Low stock',
        'sold-out' => 'Sold out',
    ];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $categoryId = $request->integer('category') ?: null;
        $status = array_key_exists((string) $request->query('status'), self::STATUSES) ? $request->query('status') : null;
        $threshold = (int) config('storefront.low_stock_threshold');

        $products = Product::query()
            ->with('category')
            ->when($search !== '', fn (Builder $query) => $query->search($search))
            ->when($categoryId, fn (Builder $query) => $query->where('category_id', $categoryId))
            ->when($status === 'visible', fn (Builder $query) => $query->published())
            ->when($status === 'hidden', fn (Builder $query) => $query->where(fn (Builder $query) => $query->whereNull('published_at')->orWhere('published_at', '>', now())))
            ->when($status === 'low', fn (Builder $query) => $query->whereBetween('stock_quantity', [1, $threshold]))
            ->when($status === 'sold-out', fn (Builder $query) => $query->where('stock_quantity', 0))
            ->orderBy('name')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => Category::query()->orderBy('position')->get(['id', 'name']),
            'search' => $search,
            'categoryId' => $categoryId,
            'status' => $status,
            'statuses' => self::STATUSES,
        ]);
    }

    public function create(): View
    {
        return $this->form(new Product(['stock_quantity' => 1]));
    }

    public function store(ProductRequest $request, CreateProduct $createProduct): RedirectResponse
    {
        $product = $createProduct->handle($request->productAttributes(), $request->isVisible(), $request->newPhotos());

        return to_route('admin.products.edit', $product)->with('status', "“{$product->name}” was added.");
    }

    public function edit(Product $product): View
    {
        return $this->form($product);
    }

    public function update(ProductRequest $request, Product $product, UpdateProduct $updateProduct): RedirectResponse
    {
        $updateProduct->handle($product, $request->productAttributes(), $request->isVisible(), $request->keptPhotos(), $request->newPhotos());

        return to_route('admin.products.edit', $product)->with('status', "“{$product->name}” was saved.");
    }

    /**
     * One-click Show / Hide from the product list.
     */
    public function updateVisibility(ProductVisibilityRequest $request, Product $product, SetProductVisibility $setProductVisibility): RedirectResponse
    {
        $setProductVisibility->handle($product, $request->boolean('is_visible'));

        return back()->with('status', $product->isPublished()
            ? "“{$product->name}” is visible on the site."
            : "“{$product->name}” is hidden from shoppers.");
    }

    private function form(Product $product): View
    {
        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::query()->orderBy('position')->get(['id', 'name']),
            'collections' => collect(config('storefront.collections'))->pluck('name'),
        ]);
    }
}
