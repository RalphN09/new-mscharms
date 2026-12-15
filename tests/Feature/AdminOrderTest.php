<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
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
            ->assertSee('Orders appear here once checkout is live on the site.');
    }

    public function test_status_is_derived_from_the_timestamps(): void
    {
        $this->assertSame(OrderStatus::Placed, Order::factory()->create()->status());
        $this->assertSame(OrderStatus::Paid, Order::factory()->paid()->create()->status());
        $this->assertSame(OrderStatus::Shipped, Order::factory()->shipped()->create()->status());
        $this->assertSame(OrderStatus::Delivered, Order::factory()->delivered()->create()->status());
        $this->assertSame(OrderStatus::Cancelled, Order::factory()->paid()->cancelled()->create()->status());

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
        $order = Order::factory()->paid()->create([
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
            ->assertSee('Paid, to ship')
            ->assertSee('Ada Lovelace')
            ->assertSee('ada@example.com')
            ->assertSee($item->product_name)
            ->assertSee($item->sku)
            ->assertSee('EARS15')
            ->assertSee('−$10');
    }
}
