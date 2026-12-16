<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\DeleteOrder;
use App\Actions\Admin\UpdateOrderStatus;
use App\Enums\OrderStatus;
use App\Http\Requests\Admin\OrderStatusRequest;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Order list and detail. Checkout creates orders; here they are confirmed, sent out,
 * marked delivered (cash collected) or cancelled, and finished ones deleted.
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

    public function destroy(Order $order, DeleteOrder $deleteOrder): RedirectResponse
    {
        $deleteOrder->handle($order);

        return to_route('admin.orders.index')->with('status', "Order {$order->reference} was deleted.");
    }

    public function updateStatus(OrderStatusRequest $request, Order $order, UpdateOrderStatus $updateOrderStatus): RedirectResponse
    {
        $updateOrderStatus->handle($order, $request->status());

        return to_route('admin.orders.show', $order)->with('status', "Order {$order->reference} is now “{$order->status()->label()}”.");
    }
}
