<?php

namespace Tests\Feature;

use App\Http\Controllers\CartController;
use App\Models\Category;
use App\Models\Product;
use App\Models\Promotion;
use App\Support\Promotions\BagDiscount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartPromoCodeTest extends TestCase
{
    use RefreshDatabase;

    private Product $ring;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ring = Product::factory()->create(['name' => 'Soleil Signet Ring', 'price' => 115000, 'stock_quantity' => 5]);
        $this->post(route('cart.items.store'), ['product_id' => $this->ring->id]);
    }

    public function test_applying_a_code_discounts_the_total(): void
    {
        Promotion::factory()->percentage(10)->create(['code' => 'SOLEIL10']);

        $this->post(route('cart.promo.store'), ['promo_code' => ' soleil10 '])
            ->assertRedirect(route('cart.show'))
            ->assertSessionHas('status', 'The code SOLEIL10 was applied: you save $115.')
            ->assertSessionHas(CartController::PROMO_SESSION_KEY, 'SOLEIL10');

        $this->get(route('cart.show'))
            ->assertOk()
            ->assertSeeInOrder(['Subtotal', '$1,150', 'Promo code', 'SOLEIL10', '−$115', 'Total', '$1,035'])
            ->assertViewHas('total', 103500)
            ->assertSee(route('cart.promo.destroy'), escape: false);
    }

    public function test_refused_codes_show_why_and_are_not_saved(): void
    {
        Promotion::factory()->create(['code' => 'BIGSPEND', 'minimum_subtotal' => 200000]);

        $this->from(route('cart.show'))
            ->post(route('cart.promo.store'), ['promo_code' => 'BIGSPEND'])
            ->assertSessionHasErrors(['promo_code' => 'Add $850 more to use this code.'])
            ->assertSessionMissing(CartController::PROMO_SESSION_KEY);

        $this->post(route('cart.promo.store'), ['promo_code' => 'NOPE'])
            ->assertSessionHasErrors(['promo_code' => 'We don\'t recognise the code “NOPE”.']);

        $this->post(route('cart.promo.store'), ['promo_code' => ''])
            ->assertSessionHasErrors(['promo_code' => 'Enter a promo code.']);
    }

    public function test_removing_a_code(): void
    {
        Promotion::factory()->create(['code' => 'SOLEIL10']);
        $this->post(route('cart.promo.store'), ['promo_code' => 'SOLEIL10']);

        $this->delete(route('cart.promo.destroy'))
            ->assertRedirect(route('cart.show'))
            ->assertSessionMissing(CartController::PROMO_SESSION_KEY);

        $this->get(route('cart.show'))->assertViewHas('total', 115000);
    }

    public function test_a_saved_code_that_stops_applying_is_removed_with_a_notice(): void
    {
        $promotion = Promotion::factory()->create(['code' => 'SOLEIL10']);
        $this->post(route('cart.promo.store'), ['promo_code' => 'SOLEIL10']);

        $promotion->update(['ends_at' => now()->subMinute()]);

        $this->get(route('cart.show'))
            ->assertSee('The code SOLEIL10 was removed: This code has expired.')
            ->assertViewHas('total', 115000);

        $this->assertNull(session(CartController::PROMO_SESSION_KEY));
    }

    public function test_a_code_saved_from_an_empty_bag_applies_once_pieces_are_added(): void
    {
        $this->delete(route('cart.items.destroy', array_key_first(session(CartController::SESSION_KEY))));
        $earrings = Category::factory()->create();
        Promotion::factory()->forCategories($earrings)->fixed(5000)->create(['code' => 'EARS50']);

        $this->post(route('cart.promo.store'), ['promo_code' => 'ears50'])
            ->assertSessionHas('status', 'The code EARS50 is saved and will apply when you add pieces to your bag.');

        $this->post(route('cart.items.store'), ['product_id' => Product::factory()->for($earrings)->create(['price' => 89000])->id]);

        $this->get(route('cart.show'))->assertViewHas('total', 84000)->assertSee('EARS50');
    }

    public function test_automatic_offers_apply_without_a_code_and_are_counted_once_per_visitor(): void
    {
        $offer = Promotion::factory()->automatic()->percentage(20)->create(['name' => 'Winter Edit']);

        $this->get(route('cart.show'))
            ->assertSeeInOrder(['Winter Edit', '−$230'])
            ->assertViewHas('discount', fn (BagDiscount $discount): bool => $discount->applied->promotion->is($offer))
            ->assertViewHas('total', 92000);

        $this->get(route('cart.show'));

        $this->assertSame(1, $offer->fresh()->times_applied);
    }

    public function test_applying_codes_is_rate_limited(): void
    {
        foreach (range(1, 10) as $attempt) {
            $this->post(route('cart.promo.store'), ['promo_code' => "GUESS{$attempt}"]);
        }

        $this->post(route('cart.promo.store'), ['promo_code' => 'GUESS11'])->assertTooManyRequests();
    }
}
