<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Read-only order list and detail. Orders are created by checkout (not built yet).
 */
class OrderController extends AdminController
{
    public const PER_PAGE = 25;

    public function index(Request $request): View
    {
        $status = OrderStatus::tryFrom((string) $request->query('status'));

        return view('admin.orders.index', [
            'orders' => Order::query()
                ->withCount('items')
                ->when($status, fn (Builder $query) => $query->inStatus($status))
                ->latest('placed_at')
                ->paginate(self::PER_PAGE)
                ->withQueryString(),
            'status' => $status,
            'hasAnyOrders' => Order::query()->exists(),
        ]);
    }

    public function show(Order $order): View
    {
        return view('admin.orders.show', [
            'order' => $order->load(['items', 'user', 'promotion']),
        ]);
    }
}
