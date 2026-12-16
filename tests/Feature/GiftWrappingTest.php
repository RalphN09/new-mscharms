<?php

namespace Tests\Feature;

use App\Enums\Governorate;
use App\Models\Order;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\User;
use App\Support\GiftWrapping;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class GiftWrappingTest extends TestCase
{
    use RefreshDatabase;

    private Product $ring;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        app(GiftWrapping::class)->update(true, 500);
        $this->ring = Product::factory()->create(['name' => 'Soleil Signet Ring', 'price' => 115000, 'stock_quantity' => 5]);
    }

    private function bagLineKey(): string
    {
        return array_key_first(session('cart'));
    }

    private function placeOrder(): Order
    {
        $this->post(route('checkout.store'), [
            'customer_name' => 'Nour Haddad',
            'phone' => '70 123 456',
            'governorate' => Governorate::Beirut->value,
            'city' => 'Hamra',
            'street' => 'Bliss Street',
            'building' => 'Hamra Square',
        ])->assertRedirect();

        return Order::query()->latest('id')->firstOrFail();
    }

    public function test_a_shopper_gift_wraps_a_piece_with_a_note_in_the_bag(): void
    {
        $this->post(route('cart.items.store'), ['product_id' => $this->ring->id, 'quantity' => 2]);
        $line = $this->bagLineKey();

        $this->get(route('cart.show'))->assertSee('Gift wrap these pieces')->assertSee('$5 each')->assertDontSee('Card note');

        $this->patch(route('cart.items.gift.update', $line), ['gift_wrap' => '1'])
            ->assertRedirect(route('cart.show'))
            ->assertSessionHas('status', 'These pieces will be gift wrapped.');

        $this->patch(route('cart.items.gift.update', $line), ['gift_wrap' => '1', 'gift_note' => '  Happy birthday, love Maya  '])
            ->assertSessionHas('status', 'Your gift note was saved.');

        $this->get(route('cart.show'))
            ->assertSee('Card note')
            ->assertSee('value="Happy birthday, love Maya"', escape: false)
            ->assertSeeInOrder(['Gift wrapping', '$10', 'Total', '$2,310'])
            ->assertViewHas('total', 231000);

        $this->post(route('cart.items.store'), ['product_id' => $this->ring->id]);
        $this->assertTrue(session("cart.{$line}.gift_wrap"), 'Adding the same piece again keeps its gift wrapping.');

        $this->patch(route('cart.items.gift.update', $line), ['gift_wrap' => '1', 'gift_note' => str_repeat('a', GiftWrapping::NOTE_MAX_LENGTH + 1)])
            ->assertSessionHasErrors('gift_note');
    }

    public function test_wrapping_is_charged_per_piece_never_discounted_and_saved_on_the_order(): void
    {
        Promotion::factory()->percentage(10)->create(['code' => 'SOLEIL10']);
        $necklace = Product::factory()->create(['name' => 'Perla Necklace', 'price' => 50000, 'stock_quantity' => 5]);

        $this->post(route('cart.items.store'), ['product_id' => $this->ring->id, 'quantity' => 2]);
        $this->post(route('cart.items.store'), ['product_id' => $necklace->id]);
        $this->patch(route('cart.items.gift.update', $this->bagLineKey()), ['gift_wrap' => '1', 'gift_note' => 'For Maya']);
        $this->post(route('cart.promo.store'), ['promo_code' => 'SOLEIL10']);

        $this->get(route('checkout.show'))->assertSee('Gift wrapped')->assertSee('“For Maya”', escape: false)->assertSee('$10');

        $order = $this->placeOrder();

        $this->assertSame(280000, $order->subtotal);
        $this->assertSame(28000, $order->discount);
        $this->assertSame(1000, $order->gift_wrap_fee, '2 wrapped rings at $5, the necklace unwrapped.');
        $this->assertSame(280000 - 28000 + 300 + 1000, $order->total);

        $ringItem = $order->items()->where('product_name', 'Soleil Signet Ring')->sole();
        $this->assertTrue($ringItem->gift_wrap);
        $this->assertSame('For Maya', $ringItem->gift_note);
        $this->assertFalse($order->items()->where('product_name', 'Perla Necklace')->sole()->gift_wrap);

        $this->get(route('checkout.confirmation', $order))->assertSee('Gift wrapped · “For Maya”', escape: false);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.orders.show', $order))
            ->assertSee('Gift wrap')
            ->assertSee('Card: “For Maya”', escape: false)
            ->assertSeeInOrder(['Gift wrapping', '$10']);
    }

    public function test_free_wrapping_and_switching_it_off(): void
    {
        app(GiftWrapping::class)->update(true, 0);
        $this->post(route('cart.items.store'), ['product_id' => $this->ring->id]);
        $line = $this->bagLineKey();
        $this->patch(route('cart.items.gift.update', $line), ['gift_wrap' => '1']);

        $this->get(route('cart.show'))->assertSee('(free)')->assertSeeInOrder(['Gift wrapping', 'Free']);

        app(GiftWrapping::class)->update(false, 0);

        $this->get(route('cart.show'))->assertDontSee('Gift wrap this piece')->assertDontSee('Gift wrapping');
        $this->patch(route('cart.items.gift.update', $line), ['gift_wrap' => '1'])->assertNotFound();

        $order = $this->placeOrder();
        $this->assertFalse($order->items()->sole()->gift_wrap, 'A choice made before wrapping was switched off is not kept.');
        $this->assertSame(0, $order->gift_wrap_fee);
    }

    public function test_the_admin_sets_the_price_and_turns_wrapping_off(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('admin.delivery.index'))->assertOk()->assertSee('Gift wrapping')->assertSee('value="5"', escape: false);

        $zones = collect(Governorate::cases())->mapWithKeys(fn (Governorate $governorate): array => [$governorate->value => ['fee' => '5', 'is_active' => '1']])->all();

        $this->put(route('admin.delivery.update'), ['zones' => $zones, 'gift_wrap_enabled' => '1', 'gift_wrap_fee' => '7.50'])->assertRedirect();
        $this->assertSame(750, app(GiftWrapping::class)->fee());
        $this->assertTrue(app(GiftWrapping::class)->isOffered());

        $this->put(route('admin.delivery.update'), ['zones' => $zones, 'gift_wrap_enabled' => '0', 'gift_wrap_fee' => '7.50'])->assertRedirect();
        $this->assertFalse(app(GiftWrapping::class)->isOffered());

        $this->put(route('admin.delivery.update'), ['zones' => $zones, 'gift_wrap_fee' => 'free'])
            ->assertSessionHasErrors(['gift_wrap_fee' => 'Enter the gift wrapping price in dollars, e.g. 5 or 2.50.']);
    }
}
