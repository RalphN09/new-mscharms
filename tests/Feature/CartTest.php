<?php

namespace Tests\Feature;

use App\Http\Controllers\CartController;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_bag_shows_a_friendly_message(): void
    {
        $this->get(route('cart.show'))
            ->assertOk()
            ->assertViewIs('cart.show')
            ->assertSee('<title>Your bag', escape: false)
            ->assertSee('Your bag is empty')
            ->assertSee('aria-label="Shopping bag, 0 items"', escape: false);
    }

    public function test_adding_a_product_puts_it_in_the_bag(): void
    {
        $product = Product::factory()->create(['name' => 'Halo Diamond Studs', 'price' => 139000, 'stock_quantity' => 5]);

        $this->post(route('cart.items.store'), ['product_id' => $product->id])
            ->assertRedirect(route('cart.show'))
            ->assertSessionHas('status', 'Halo Diamond Studs was added to your bag.');

        $this->post(route('cart.items.store'), ['product_id' => $product->id]);

        $this->get(route('cart.show'))
            ->assertOk()
            ->assertSee('Halo Diamond Studs')
            ->assertSee('2 pieces')
            ->assertSee('$2,780')
            ->assertSee('aria-label="Shopping bag, 2 items"', escape: false)
            ->assertViewHas('subtotal', 278000)
            ->assertViewHas('itemCount', 2);
    }

    public function test_sized_products_require_a_valid_size_and_keep_sizes_on_separate_lines(): void
    {
        $ring = Product::factory()->withSizes(['5', '6'])->create(['stock_quantity' => 5]);

        $this->from(route('products.show', $ring))
            ->post(route('cart.items.store'), ['product_id' => $ring->id])
            ->assertRedirect(route('products.show', $ring))
            ->assertSessionHasErrors(['size' => 'Please select your size.']);

        $this->post(route('cart.items.store'), ['product_id' => $ring->id, 'size' => '9'])
            ->assertSessionHasErrors('size');

        $this->post(route('cart.items.store'), ['product_id' => $ring->id, 'size' => '5']);
        $this->post(route('cart.items.store'), ['product_id' => $ring->id, 'size' => '6']);

        $this->get(route('cart.show'))
            ->assertSee('Size: US 5')
            ->assertSee('Size: US 6')
            ->assertViewHas('lines', fn ($lines): bool => $lines->count() === 2);
    }

    public function test_sold_out_and_draft_products_cannot_be_added(): void
    {
        $soldOut = Product::factory()->soldOut()->create();
        $draft = Product::factory()->draft()->create();

        foreach ([$soldOut, $draft] as $product) {
            $this->post(route('cart.items.store'), ['product_id' => $product->id])
                ->assertSessionHasErrors(['product_id' => 'Sorry, this piece is no longer available.']);
        }

        $this->assertSame([], session(CartController::SESSION_KEY, []));
    }

    public function test_quantity_is_capped_to_stock(): void
    {
        $product = Product::factory()->lowStock(2)->create();

        $this->post(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => 5]);

        $this->get(route('cart.show'))
            ->assertSee('Only 2 left')
            ->assertViewHas('itemCount', 2);
    }

    public function test_quantity_can_be_updated_and_lines_removed(): void
    {
        $product = Product::factory()->create(['name' => 'Riviera Tennis Bracelet', 'stock_quantity' => 9]);
        $this->post(route('cart.items.store'), ['product_id' => $product->id]);
        $line = array_key_first(session(CartController::SESSION_KEY));

        $this->patch(route('cart.items.update', $line), ['quantity' => 3])
            ->assertRedirect(route('cart.show'));
        $this->get(route('cart.show'))->assertViewHas('itemCount', 3);

        $this->patch(route('cart.items.update', $line), ['quantity' => 0])
            ->assertSessionHasErrors('quantity');

        $this->delete(route('cart.items.destroy', $line))
            ->assertRedirect(route('cart.show'));
        $this->get(route('cart.show'))->assertSee('Your bag is empty');

        $this->delete(route('cart.items.destroy', $line))->assertNotFound();
    }

    public function test_pieces_that_became_unavailable_are_removed_with_a_notice(): void
    {
        $product = Product::factory()->create(['name' => 'Lune Pearl Pendant']);
        $this->post(route('cart.items.store'), ['product_id' => $product->id]);

        $product->update(['stock_quantity' => 0]);

        $this->get(route('cart.show'))
            ->assertOk()
            ->assertSee('Some pieces are no longer available')
            ->assertViewHas('lines', fn ($lines): bool => $lines->isEmpty())
            ->assertSee('Your bag is empty');

        $this->assertSame([], session(CartController::SESSION_KEY));
    }

    public function test_product_page_posts_to_the_bag(): void
    {
        $product = Product::factory()->create();

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('action="'.route('cart.items.store').'"', escape: false)
            ->assertSee('name="product_id" value="'.$product->id.'"', escape: false)
            ->assertSee('href="'.route('cart.show').'"', escape: false);
    }
}
