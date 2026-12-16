<?php

namespace App\Actions\Admin;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Move a cash-on-delivery order one step: confirm it, send it out, mark it delivered
 * (the cash is collected then, so `paid_at` is set too), or cancel it. Cancelling puts
 * the pieces back in stock, in the same transaction.
 */
class UpdateOrderStatus
{
    /**
     * @throws ValidationException when the order cannot move to that status (e.g. it changed meanwhile)
     */
    public function handle(Order $order, OrderStatus $next): Order
    {
        Gate::authorize('admin');

        DB::transaction(function () use ($order, $next): void {
            $current = Order::query()->lockForUpdate()->findOrFail($order->getKey());

            if (! $current->status()->canMoveTo($next)) {
                throw ValidationException::withMessages([
                    'page' => "Order {$current->reference} is “{$current->status()->label()}”, so it can’t be marked “{$next->label()}”. Refresh the page to see its latest status.",
                ]);
            }

            $now = now();
            $order->forceFill([
                $next->timestampColumn() => $now,
                ...($next === OrderStatus::Delivered ? ['paid_at' => $now] : []),
            ])->save();

            if ($next === OrderStatus::Cancelled) {
                foreach ($order->items()->whereNotNull('product_id')->get() as $item) {
                    Product::query()->whereKey($item->product_id)->increment('stock_quantity', $item->quantity);
                }
            }
        });

        return $order;
    }
}
