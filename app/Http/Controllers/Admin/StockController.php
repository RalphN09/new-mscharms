<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\UpdateStock;
use App\Http\Requests\Admin\StockRequest;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Every piece's stock in one list, sold out first, then low stock, with an inline editor.
 */
class StockController extends AdminController
{
    public const PER_PAGE = 50;

    public function index(Request $request): View
    {
        $threshold = (int) config('storefront.low_stock_threshold');
        $search = trim((string) $request->query('q'));
        $filter = in_array($request->query('filter'), ['attention'], true) ? 'attention' : null;

        $products = Product::query()
            ->with('category')
            ->when($search !== '', fn (Builder $query) => $query->search($search))
            ->when($filter === 'attention', fn (Builder $query) => $query->where('stock_quantity', '<=', $threshold))
            ->orderByRaw('case when stock_quantity = 0 then 0 when stock_quantity <= ? then 1 else 2 end', [$threshold])
            ->orderBy('stock_quantity')
            ->orderBy('name')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('admin.stock.index', [
            'products' => $products,
            'search' => $search,
            'filter' => $filter,
            'attentionCount' => Product::query()->where('stock_quantity', '<=', $threshold)->count(),
        ]);
    }

    public function update(StockRequest $request, Product $product, UpdateStock $updateStock): RedirectResponse
    {
        ['from' => $from, 'to' => $to] = $updateStock->handle(
            $product,
            $request->change(),
            (int) $request->validated('quantity'),
            (int) $request->validated('expected_quantity'),
        );

        return back()->with('status', "Stock for “{$product->name}”: {$from} → {$to}.");
    }
}
