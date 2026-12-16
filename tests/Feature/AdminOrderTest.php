<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_empty_state_until_checkout_creates_orders(): void
    {
        $this->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('No orders yet')
            ->assertSee('Orders appear here as soon as a shopper checks out.');
    }

    public function test_status_is_derived_from_the_timestamps(): void
    {
        $this->assertSame(OrderStatus::Placed, Order::factory()->create()->status());
        $this->assertSame(OrderStatus::Confirmed, Order::factory()->confirmed()->create()->status());
        $this->assertSame(OrderStatus::Shipped, Order::factory()->shipped()->create()->status());
        $this->assertSame(OrderStatus::Delivered, Order::factory()->delivered()->create()->status());
        $this->assertSame(OrderStatus::Cancelled, Order::factory()->confirmed()->cancelled()->create()->status());

        foreach (OrderStatus::cases() as $status) {
            $this->assertSame(1, Order::query()->inStatus($status)->count(), "{$status->value} should match exactly one order.");
        }
    }

    public function test_the_list_filters_by_status(): void
    {
        Order::factory()->create(['reference' => 'MC-PLACED01', 'placed_at' => now()->subDays(2)]);
        Order::factory()->shipped()->create(['reference' => 'MC-SHIPPED1', 'placed_at' => now()->subDay()]);

        $this->get(route('admin.orders.index'))->assertSeeInOrder(['MC-SHIPPED1', 'MC-PLACED01']);

        $this->get(route('admin.orders.index', ['status' => 'shipped']))
            ->assertSee('MC-SHIPPED1')
            ->assertDontSee('MC-PLACED01');
    }

    public function test_the_detail_page_shows_items_totals_and_customer(): void
    {
        $order = Order::factory()->confirmed()->create([
            'reference' => 'MC-ABCD1234',
            'customer_name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'discount' => 1000,
            'promo_code' => 'EARS15',
        ]);
        $order->refresh()->load('items');
        $item = $order->items->first();

        $this->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Order MC-ABCD1234')
            ->assertSee('Confirmed, to send')
            ->assertSee('Ada Lovelace')
            ->assertSee('ada@example.com')
            ->assertSee($item->product_name)
            ->assertSee($item->sku)
            ->assertSee('EARS15')
            ->assertSee('−$10');
    }

    public function test_an_order_moves_from_confirmed_to_delivered_with_the_cash_collected(): void
    {
        $order = Order::factory()->create(['phone' => '+96170123456']);

        $this->get(route('admin.orders.show', $order))
            ->assertSee('Confirm order')
            ->assertSee('+961 70 123 456')
            ->assertSee('https://wa.me/96170123456', escape: false)
            ->assertSee('Achrafieh, Beirut');

        foreach ([OrderStatus::Confirmed, OrderStatus::Shipped, OrderStatus::Delivered] as $next) {
            $this->patch(route('admin.orders.status.update', $order), ['status' => $next->value])
                ->assertRedirect(route('admin.orders.show', $order))
                ->assertSessionHas('status', "Order {$order->reference} is now “{$next->label()}”.");
            $this->assertSame($next, $order->fresh()->status());
        }

        $this->assertNotNull($order->fresh()->paid_at, 'Cash is collected on delivery.');
        $this->get(route('admin.orders.show', $order))->assertDontSee('Cancel order');
    }

    public function test_steps_cannot_be_skipped_or_undone(): void
    {
        $order = Order::factory()->create();

        $this->patch(route('admin.orders.status.update', $order), ['status' => 'delivered'])->assertSessionHasErrors('page');
        $this->patch(route('admin.orders.status.update', $order), ['status' => 'placed'])->assertSessionHasErrors('status');

        $delivered = Order::factory()->delivered()->create();
        $this->patch(route('admin.orders.status.update', $delivered), ['status' => 'cancelled'])->assertSessionHasErrors('page');

        $this->assertSame(OrderStatus::Placed, $order->fresh()->status());
        $this->assertSame(OrderStatus::Delivered, $delivered->fresh()->status());
    }

    public function test_cancelling_puts_the_pieces_back_in_stock(): void
    {
        $order = Order::factory()->confirmed()->create();
        $item = $order->items()->first();
        $stockBefore = $item->product->stock_quantity;

        $this->patch(route('admin.orders.status.update', $order), ['status' => 'cancelled'])->assertRedirect();

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status());
        $this->assertSame($stockBefore + $item->quantity, $item->product->fresh()->stock_quantity);

        $this->patch(route('admin.orders.status.update', $order), ['status' => 'cancelled'])->assertSessionHasErrors('page');
        $this->assertSame($stockBefore + $item->quantity, $item->product->fresh()->stock_quantity, 'Cancelling twice does not restock twice.');
    }

    public function test_finished_orders_can_be_deleted_after_confirmation(): void
    {
        $delivered = Order::factory()->delivered()->create(['reference' => 'MC-DELIVER1']);
        $cancelled = Order::factory()->cancelled()->create(['reference' => 'MC-CANCEL01']);

        $this->get(route('admin.orders.index'))
            ->assertSee('data-confirm="Delete order MC-DELIVER1? It will be removed for good and cannot be brought back."', escape: false)
            ->assertSee(route('admin.orders.destroy', $cancelled), escape: false);
        $this->get(route('admin.orders.show', $delivered))->assertSee('Delete order');

        $this->delete(route('admin.orders.destroy', $delivered))
            ->assertRedirect(route('admin.orders.index'))
            ->assertSessionHas('status', 'Order MC-DELIVER1 was deleted.');
        $this->delete(route('admin.orders.destroy', $cancelled))->assertRedirect(route('admin.orders.index'));

        $this->assertModelMissing($delivered);
        $this->assertModelMissing($cancelled);
        $this->assertSame(0, OrderItem::query()->whereIn('order_id', [$delivered->id, $cancelled->id])->count(), 'Items go with the order.');
        $this->get(route('admin.orders.index'))
            ->assertSee('Order MC-CANCEL01 was deleted.')
            ->assertDontSee(route('admin.orders.show', $delivered), escape: false)
            ->assertDontSee(route('admin.orders.show', $cancelled), escape: false);
    }

    public function test_open_orders_must_be_cancelled_before_they_can_be_deleted(): void
    {
        foreach ([Order::factory()->create(), Order::factory()->confirmed()->create(), Order::factory()->shipped()->create()] as $order) {
            $this->get(route('admin.orders.show', $order))->assertDontSee('Delete order');

            $this->delete(route('admin.orders.destroy', $order))->assertSessionHasErrors('page');
            $this->assertModelExists($order);
        }

        $this->get(route('admin.orders.index'))->assertDontSee('data-confirm="Delete order', escape: false);
    }
}
