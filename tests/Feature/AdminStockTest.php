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

    public function test_setting_stock_replaces_the_total_and_the_storefront_follows(): void
    {
        $product = Product::factory()->create(['name' => 'Perla Drops', 'stock_quantity' => 10]);

        $this->from(route('admin.stock.index'))
            ->patch(route('admin.products.stock.update', $product), $this->change('set', 2, 10))
            ->assertRedirect(route('admin.stock.index'))
            ->assertSessionHas('status', 'Stock for “Perla Drops”: 10 → 2.');

        $this->assertSame(2, $product->fresh()->stock_quantity);
        $this->get(route('products.show', $product))->assertSee('Only 2 left');

        $this->patch(route('admin.products.stock.update', $product), $this->change('set', 0, 2));
        $this->assertSame(0, $product->fresh()->stock_quantity);
        $this->get(route('products.show', $product))->assertSee('Sold out');
    }

    public function test_adding_and_removing_change_stock_relative_to_the_current_count(): void
    {
        $product = Product::factory()->create(['name' => 'Lune Pendant', 'stock_quantity' => 4]);

        $this->patch(route('admin.products.stock.update', $product), $this->change('add', 12, 4))
            ->assertSessionHas('status', 'Stock for “Lune Pendant”: 4 → 16.');
        $this->assertSame(16, $product->fresh()->stock_quantity);

        $this->patch(route('admin.products.stock.update', $product), $this->change('remove', 16, 16))
            ->assertSessionHas('status', 'Stock for “Lune Pendant”: 16 → 0.');
        $this->assertSame(0, $product->fresh()->stock_quantity);
        $this->get(route('products.show', $product))->assertSee('Sold out');
    }

    public function test_adding_and_removing_apply_to_the_current_count_even_from_a_stale_page(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 9]);

        $this->patch(route('admin.products.stock.update', $product), $this->change('add', 5, 3))
            ->assertSessionHasNoErrors();

        $this->assertSame(14, $product->fresh()->stock_quantity);
    }

    public function test_setting_stock_from_a_stale_page_is_refused(): void
    {
        $product = Product::factory()->create(['name' => 'Gold Cuff', 'stock_quantity' => 7]);

        $this->from(route('admin.stock.index'))
            ->patch(route('admin.products.stock.update', $product), $this->change('set', 20, 6))
            ->assertRedirect(route('admin.stock.index'))
            ->assertSessionHasErrors(['quantity' => 'Stock for “Gold Cuff” changed to 7 since this page loaded. Check it and try again.'], errorBag: 'stock-'.$product->id);

        $this->assertSame(7, $product->fresh()->stock_quantity);
    }

    public function test_stock_can_never_go_below_zero_or_above_the_maximum(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 3]);
        $bag = 'stock-'.$product->id;

        $this->patch(route('admin.products.stock.update', $product), $this->change('remove', 4, 3))
            ->assertSessionHasErrors(['quantity' => 'Only 3 in stock, so 4 can’t be removed.'], errorBag: $bag);

        $this->patch(route('admin.products.stock.update', $product), $this->change('add', 65535, 3))
            ->assertSessionHasErrors(['quantity' => 'Stock cannot be above 65,535.'], errorBag: $bag);

        $this->assertSame(3, $product->fresh()->stock_quantity);
    }

    public function test_invalid_input_is_refused_with_clear_messages(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 4]);
        $bag = 'stock-'.$product->id;

        $cases = [
            [$this->change('set', '-1', 4), 'quantity', 'Stock cannot be below 0.'],
            [$this->change('set', '2.5', 4), 'quantity', 'Stock must be a whole number.'],
            [$this->change('set', '', 4), 'quantity', 'Enter how many are in stock (0 if none).'],
            [$this->change('set', '70000', 4), 'quantity', 'Stock cannot be above 65,535.'],
            [$this->change('add', '0', 4), 'quantity', 'Enter at least 1 to add or remove.'],
            [$this->change('remove', '', 4), 'quantity', 'Enter how many to add or remove.'],
            [$this->change('double', '2', 4), 'change', 'Choose whether to set, add or remove stock.'],
            [['change' => 'set', 'quantity' => '2'], 'expected_quantity', 'This page is out of date. Reload it and try again.'],
        ];

        foreach ($cases as [$payload, $field, $message]) {
            $this->from(route('admin.stock.index'))
                ->patch(route('admin.products.stock.update', $product), $payload)
                ->assertRedirect(route('admin.stock.index'))
                ->assertSessionHasErrors([$field => $message], errorBag: $bag);
        }

        $this->assertSame(4, $product->fresh()->stock_quantity);
    }

    /**
     * Rendering is checked on its own: asserting on the session first would replace the stored errors.
     */
    public function test_an_error_is_shown_on_its_own_row(): void
    {
        $failed = Product::factory()->create(['name' => 'Failed Ring', 'stock_quantity' => 1]);
        $stale = Product::factory()->create(['name' => 'Stale Ring', 'stock_quantity' => 2]);
        Product::factory()->create(['name' => 'Other Ring', 'stock_quantity' => 30]);

        $this->from(route('admin.stock.index'))
            ->patch(route('admin.products.stock.update', $failed), $this->change('remove', 5, 1));

        $this->get(route('admin.stock.index'))
            ->assertSeeInOrder(['Failed Ring', 'Only 1 in stock, so 5 can’t be removed.', 'Other Ring']);

        $this->from(route('admin.stock.index'))
            ->patch(route('admin.products.stock.update', $stale), $this->change('set', 9, 3));

        $this->get(route('admin.stock.index'))
            ->assertSeeInOrder(['Stale Ring', 'Stock for “Stale Ring” changed to 2 since this page loaded.', 'Other Ring'])
            ->assertDontSee('Only 1 in stock, so 5 can’t be removed.');
    }

    public function test_the_bag_follows_admin_stock_changes(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 10]);
        $this->post(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => 4]);

        $this->patch(route('admin.products.stock.update', $product), $this->change('remove', 8, 10));
        $this->get(route('cart.show'))->assertSee('Only 2 left')->assertViewHas('itemCount', 2);

        $this->patch(route('admin.products.stock.update', $product), $this->change('set', 0, 2));
        $this->get(route('cart.show'))->assertSee('Some pieces are no longer available')->assertViewHas('itemCount', 0);

        $this->post(route('cart.items.store'), ['product_id' => $product->id])
            ->assertSessionHasErrors(['product_id' => 'Sorry, this piece is no longer available.']);
    }

    /**
     * @return array{change: string, quantity: int|string, expected_quantity: int}
     */
    private function change(string $change, int|string $quantity, int $expectedQuantity): array
    {
        return ['change' => $change, 'quantity' => $quantity, 'expected_quantity' => $expectedQuantity];
    }
}
