<?php

namespace App\Actions\Admin;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Delete a finished order (delivered or cancelled) to tidy the order list. Its items go with
 * it. Open orders are refused: cancelling first puts their pieces back in stock.
 */
class DeleteOrder
{
    /**
     * @throws ValidationException when the order is still open
     */
    public function handle(Order $order): void
    {
        Gate::authorize('admin');

        if (! in_array($order->status(), [OrderStatus::Delivered, OrderStatus::Cancelled], true)) {
            throw ValidationException::withMessages([
                'page' => "Order {$order->reference} is still open (“{$order->status()->label()}”). Cancel it first so its pieces go back in stock, then delete it.",
            ]);
        }

        $order->delete();
    }
}
