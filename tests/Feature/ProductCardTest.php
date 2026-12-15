<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCardTest extends TestCase
{
    use RefreshDatabase;

    public function test_low_stock_cards_show_how_many_are_left(): void
    {
        $product = Product::factory()->lowStock(2)->create();

        $this->blade('<x-storefront.product-card :product="$product" />', ['product' => $product])
            ->assertSee('Only 2 left')
            ->assertDontSee('Sold out');
    }

    public function test_sold_out_cards_show_a_muted_sold_out_badge_and_no_remaining_count(): void
    {
        $product = Product::factory()->soldOut()->onSale()->create();

        $this->blade('<x-storefront.product-card :product="$product" />', ['product' => $product])
            ->assertSee('badge-muted', escape: false)
            ->assertSee('Sold out')
            ->assertDontSee('Only ');
    }

    public function test_cards_with_plenty_in_stock_show_no_stock_message(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 20, 'published_at' => now()->subYear(), 'compare_at_price' => null]);

        $this->blade('<x-storefront.product-card :product="$product" />', ['product' => $product])
            ->assertDontSee('Only ')
            ->assertDontSee('Sold out')
            ->assertDontSee('In stock');
    }

    public function test_listings_follow_the_current_stock(): void
    {
        $product = Product::factory()->create(['name' => 'Lune Hoops', 'stock_quantity' => 20]);

        $this->get(route('search'))->assertSee('Lune Hoops')->assertDontSee('Only 3 left');

        $product->update(['stock_quantity' => 3]);
        $this->get(route('search'))->assertSee('Only 3 left');

        $product->update(['stock_quantity' => 0]);
        $this->get(route('search'))->assertSee('Sold out')->assertDontSee('Only 3 left');
    }
}
