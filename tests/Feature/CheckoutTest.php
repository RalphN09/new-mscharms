<?php

namespace Tests\Feature;

use App\Actions\PlaceOrder;
use App\Enums\Governorate;
use App\Enums\OrderStatus;
use App\Mail\OrderPlaced;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private Product $ring;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->ring = Product::factory()->create(['name' => 'Soleil Signet Ring', 'price' => 115000, 'stock_quantity' => 5]);
    }

    private function addToBag(Product $product, int $quantity = 1): void
    {
        $this->post(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => $quantity]);
    }

    /**
     * A valid checkout form for an address in Achrafieh, Beirut.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function form(array $overrides = []): array
    {
        return [
            'customer_name' => 'Nour Haddad',
            'phone' => '03 123 456',
            'email' => 'Nour@Example.com',
            'governorate' => 'beirut',
            'city' => 'Achrafieh',
            'street' => 'Rue Sursock',
            'building' => 'Sursock Tower',
            'floor' => '4',
            'apartment' => '4B',
            'landmark' => 'Facing the museum',
            'delivery_notes' => 'Call when downstairs',
            ...$overrides,
        ];
    }

    public function test_the_bag_leads_to_checkout_and_an_empty_bag_goes_back(): void
    {
        $this->get(route('checkout.show'))->assertRedirect(route('cart.show'));

        $this->addToBag($this->ring);

        $this->get(route('cart.show'))->assertSee(route('checkout.show'), escape: false)->assertSee('From $3');

        $this->get(route('checkout.show'))
            ->assertOk()
            ->assertSee('Soleil Signet Ring')
            ->assertSee('Cash on delivery')
            ->assertSee('Mount Lebanon')
            ->assertSee('Keserwan-Jbeil')
            ->assertSee('Achrafieh')
            ->assertSee('Other, not listed');
    }

    public function test_a_guest_places_a_cash_on_delivery_order(): void
    {
        $this->addToBag($this->ring, 2);

        $response = $this->post(route('checkout.store'), $this->form());

        $order = Order::query()->sole();
        $response->assertRedirect(route('checkout.confirmation', $order));

        $this->assertNull($order->user_id);
        $this->assertSame('+9613123456', $order->phone);
        $this->assertSame('nour@example.com', $order->email);
        $this->assertSame(Governorate::Beirut, $order->governorate);
        $this->assertSame('Beirut', $order->district);
        $this->assertSame('Achrafieh', $order->city);
        $this->assertSame(230000, $order->subtotal);
        $this->assertSame(300, $order->delivery_fee);
        $this->assertSame(230300, $order->total);
        $this->assertSame('cash_on_delivery', $order->payment_method);
        $this->assertSame(OrderStatus::Placed, $order->status());
        $this->assertMatchesRegularExpression('/^MC-[A-Z0-9]{8}$/', $order->reference);

        $item = $order->items()->sole();
        $this->assertSame(['Soleil Signet Ring', 2, 115000, 230000], [$item->product_name, $item->quantity, $item->unit_price, $item->line_total]);
        $this->assertSame(3, $this->ring->fresh()->stock_quantity);
        $this->assertNull(session('cart'), 'The bag is emptied.');

        Mail::assertQueued(OrderPlaced::class, fn (OrderPlaced $mail): bool => $mail->hasTo('nour@example.com') && $mail->order->is($order));

        $this->get(route('checkout.confirmation', $order))
            ->assertOk()
            ->assertSee($order->reference)
            ->assertSee('Thank you, Nour')
            ->assertSee('+961 3 123 456')
            ->assertSee('Sursock Tower, Floor 4, Apt 4B')
            ->assertSee('Near Facing the museum')
            ->assertSee('$2,303');
    }

    public function test_the_fee_follows_the_governorate_and_is_free_above_the_threshold(): void
    {
        DeliveryZone::query()->where('governorate', 'south')->update(['fee' => 700, 'free_over' => 200000]);
        $this->addToBag($this->ring);

        $this->post(route('checkout.store'), $this->form(['governorate' => 'south', 'city' => 'Tyre (Sour)', 'email' => null]));

        $order = Order::query()->sole();
        $this->assertSame('Tyre', $order->district);
        $this->assertSame(700, $order->delivery_fee);
        $this->assertSame(115700, $order->total);
        Mail::assertNothingQueued();

        $this->addToBag($this->ring, 2);
        $this->post(route('checkout.store'), $this->form(['governorate' => 'south', 'city' => 'Tyre (Sour)', 'phone' => '70 111 222']));

        $this->assertSame(0, Order::query()->latest('id')->first()->delivery_fee, 'Free from $2,000.');
    }

    public function test_the_promo_code_discount_is_applied_and_its_use_recorded(): void
    {
        $promotion = Promotion::factory()->percentage(10)->create(['code' => 'SOLEIL10']);
        $this->addToBag($this->ring);
        $this->post(route('cart.promo.store'), ['promo_code' => 'SOLEIL10']);

        $this->get(route('checkout.show'))->assertSee('SOLEIL10')->assertSee('−$115');

        $this->post(route('checkout.store'), $this->form());

        $order = Order::query()->sole();
        $this->assertSame(11500, $order->discount);
        $this->assertSame('SOLEIL10', $order->promo_code);
        $this->assertSame(115000 - 11500 + 300, $order->total);
        $this->assertSame(1, $promotion->redemptions()->count());
        $this->assertSame($order->reference, $promotion->redemptions()->sole()->order_reference);
        $this->assertNull(session('cart_promo_code'));
    }

    public function test_an_unlisted_area_can_be_typed_under_other(): void
    {
        $this->addToBag($this->ring);

        $this->post(route('checkout.store'), $this->form(['governorate' => 'mount-lebanon', 'city' => '__other', 'city_other' => 'Mar Roukoz']))
            ->assertRedirect();

        $order = Order::query()->sole();
        $this->assertSame('Mar Roukoz', $order->city);
        $this->assertNull($order->district);
        $this->assertSame(Governorate::MountLebanon, $order->governorate);
    }

    public function test_invalid_details_are_refused_with_clear_messages(): void
    {
        $this->addToBag($this->ring);

        $this->post(route('checkout.store'), $this->form(['phone' => '01 123 456']))
            ->assertSessionHasErrors(['phone' => 'Enter a Lebanese mobile number, e.g. 70 123 456 or 03 123 456.']);

        $this->post(route('checkout.store'), $this->form(['governorate' => 'north', 'city' => 'Achrafieh']))
            ->assertSessionHasErrors(['city' => 'Choose a city or area in North, or pick “Other”.']);

        $this->post(route('checkout.store'), $this->form(['city' => '__other', 'city_other' => '']))
            ->assertSessionHasErrors(['city_other' => 'Type the name of your city, town or area.']);

        $this->post(route('checkout.store'), $this->form(['governorate' => 'atlantis']))->assertSessionHasErrors('governorate');

        $this->post(route('checkout.store'), $this->form(['street' => '', 'building' => ' ']))
            ->assertSessionHasErrors(['street' => 'Enter the street or neighbourhood.', 'building' => 'Enter the building name or number.']);

        DeliveryZone::query()->where('governorate', 'akkar')->update(['is_active' => false]);
        $this->post(route('checkout.store'), $this->form(['governorate' => 'akkar', 'city' => 'Halba']))
            ->assertSessionHasErrors(['governorate' => 'We don’t deliver to this governorate at the moment.']);
        $this->get(route('checkout.show'))->assertDontSee('<option value="akkar"', escape: false);

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(5, $this->ring->fresh()->stock_quantity);
    }

    public function test_a_piece_that_sold_out_meanwhile_is_refused_and_nothing_is_saved(): void
    {
        $this->addToBag($this->ring, 3);
        $this->ring->update(['stock_quantity' => 2]);

        $this->post(route('checkout.store'), $this->form())->assertRedirect();
        $this->assertSame(1, Order::query()->count(), 'The bag caps the quantity to the stock left, so the order goes through for 2.');
        $this->assertSame(2, Order::query()->sole()->items()->sole()->quantity);
        $this->assertSame(0, $this->ring->fresh()->stock_quantity);

        $necklace = Product::factory()->create(['name' => 'Perla Necklace', 'stock_quantity' => 1]);
        $this->addToBag($necklace);
        $this->actingAs(User::factory()->create());

        $placeOrder = app(PlaceOrder::class);
        $necklace->update(['stock_quantity' => 0]);

        $this->assertThrows(fn () => $placeOrder->handle([
            'customer_name' => 'Nour', 'phone' => '+96170111222', 'email' => null, 'governorate' => 'beirut', 'district' => 'Beirut',
            'city' => 'Hamra', 'street' => 'Bliss', 'building' => '1', 'floor' => null, 'apartment' => null, 'landmark' => null, 'delivery_notes' => null,
        ], null));
        $this->assertSame(1, Order::query()->count());
    }

    public function test_one_phone_number_cannot_pile_up_unconfirmed_orders(): void
    {
        Order::factory()->count(PlaceOrder::MAX_UNCONFIRMED_PER_PHONE)->create(['phone' => '+9613123456']);
        $this->addToBag($this->ring);

        $this->post(route('checkout.store'), $this->form())->assertSessionHasErrors('phone');
        $this->assertSame(5, $this->ring->fresh()->stock_quantity);

        Order::query()->first()->update(['confirmed_at' => now()]);
        $this->post(route('checkout.store'), $this->form())->assertRedirect();
        $this->assertSame(4, $this->ring->fresh()->stock_quantity);
    }

    public function test_a_signed_in_customer_finds_their_last_address_and_sees_their_orders(): void
    {
        $user = User::factory()->create(['name' => 'Nour Haddad', 'email' => 'nour@example.com']);
        $this->actingAs($user);
        $this->addToBag($this->ring);

        $this->get(route('checkout.show'))->assertSee('value="Nour Haddad"', escape: false)->assertSee('value="nour@example.com"', escape: false);

        $this->post(route('checkout.store'), $this->form(['governorate' => 'keserwan-jbeil', 'city' => 'Jounieh', 'phone' => '+961 70 123 456']));
        $order = $user->orders()->sole();

        $this->addToBag($this->ring);
        $this->get(route('checkout.show'))
            ->assertSee('value="+961 70 123 456"', escape: false)
            ->assertSee('<option value="keserwan-jbeil" selected', escape: false)
            ->assertSee('<option value="Jounieh" selected', escape: false)
            ->assertSee('value="Sursock Tower"', escape: false);

        $this->get(route('account'))->assertSee($order->reference)->assertSee('Received');
    }

    public function test_the_confirmation_page_is_private(): void
    {
        $order = Order::factory()->create();

        $this->get(route('checkout.confirmation', $order))->assertNotFound();
        $this->actingAs(User::factory()->create())->get(route('checkout.confirmation', $order))->assertNotFound();

        $owner = User::factory()->create();
        $order->update(['user_id' => $owner->id]);
        $this->actingAs($owner)->get(route('checkout.confirmation', $order))->assertOk();
    }
}
