<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Promotion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromotionStorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_page_hints_at_a_promotion_that_covers_it(): void
    {
        $earrings = Category::factory()->create();
        $hoops = Product::factory()->for($earrings)->create(['price' => 100000]);
        $ring = Product::factory()->create();
        Promotion::factory()->forCategories($earrings)->percentage(15)->create(['code' => 'EARS15', 'show_on_product_pages' => true, 'minimum_subtotal' => 50000]);

        $this->get(route('products.show', $hoops))
            ->assertSee('Use code')
            ->assertSee('EARS15')
            ->assertSee('15% off')
            ->assertSee('on orders of $500+');

        $this->get(route('products.show', $ring))->assertDontSee('EARS15');
    }

    public function test_automatic_offer_hint_needs_no_code(): void
    {
        $product = Product::factory()->create();
        Promotion::factory()->automatic()->fixed(5000)->create(['show_on_product_pages' => true]);

        $this->get(route('products.show', $product))->assertSee('$50 off, applied in your bag');
    }

    public function test_pop_up_announces_the_newest_live_pop_up_promotion_only(): void
    {
        Promotion::factory()->create(['code' => 'QUIET10']);

        $this->get(route('home'))->assertDontSee('data-promo-popup', escape: false);

        Promotion::factory()->popup()->percentage(20)->create(['code' => 'LOUD20', 'popup_title' => 'Twenty percent, this week']);

        $this->get(route('home'))
            ->assertSee('data-promo-popup', escape: false)
            ->assertDontSee('data-promo-always', escape: false)
            ->assertSee('Twenty percent, this week')
            ->assertSee('LOUD20')
            ->assertSee('Apply to my bag')
            ->assertDontSee('QUIET10');
    }
}
