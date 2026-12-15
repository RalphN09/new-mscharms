<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminStockTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_the_list_puts_sold_out_first_then_low_stock(): void
    {
        Product::factory()->create(['name' => 'Plenty Ring', 'stock_quantity' => 40]);
        Product::factory()->create(['name' => 'Last Two Hoops', 'stock_quantity' => 2]);
        Product::factory()->create(['name' => 'Gone Cuff', 'stock_quantity' => 0]);
        Product::factory()->draft()->create(['name' => 'Hidden Studs', 'stock_quantity' => 5]);

        $this->get(route('admin.stock.index'))
            ->assertOk()
            ->assertSeeInOrder(['Gone Cuff', 'Last Two Hoops', 'Hidden Studs', 'Plenty Ring']);

        $this->get(route('admin.stock.index', ['filter' => 'attention']))
            ->assertSee('Gone Cuff')
            ->assertSee('Last Two Hoops')
            ->assertDontSee('Plenty Ring')
            ->assertSee('Low or sold out');
    }

    public function test_admin_updates_stock_inline_and_the_storefront_follows(): void
    {
        $product = Product::factory()->create(['name' => 'Perla Drops', 'stock_quantity' => 10]);

        $this->from(route('admin.stock.index'))
            ->patch(route('admin.products.stock.update', $product), ['stock_quantity' => '2'])
            ->assertRedirect(route('admin.stock.index'))
            ->assertSessionHas('status', 'Stock for “Perla Drops” is now 2.');

        $this->assertSame(2, $product->fresh()->stock_quantity);
        $this->get(route('products.show', $product))->assertSee('Only 2 left');

        $this->patch(route('admin.products.stock.update', $product), ['stock_quantity' => '0']);
        $this->get(route('products.show', $product))->assertSee('Sold out');
    }

    public function test_invalid_stock_is_refused(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 4]);

        foreach (['-1' => 'Stock cannot be below 0.', '2.5' => 'Stock must be a whole number.', '' => 'Enter how many are in stock (0 if none).'] as $value => $message) {
            $this->from(route('admin.stock.index'))
                ->patch(route('admin.products.stock.update', $product), ['stock_quantity' => $value])
                ->assertSessionHasErrors(['stock_quantity' => $message]);
        }

        $this->assertSame(4, $product->fresh()->stock_quantity);
    }
}
