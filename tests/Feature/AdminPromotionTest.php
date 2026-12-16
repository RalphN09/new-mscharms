<?php

namespace Tests\Feature;

use App\Enums\DiscountType;
use App\Enums\PromotionDisplay;
use App\Enums\PromotionScope;
use App\Enums\PromotionTrigger;
use App\Models\Category;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\User;
use App\Models\UserPromotionCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPromotionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    /**
     * A valid form submission for a public 15% code on the whole order.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function form(array $overrides = []): array
    {
        return [
            'name' => 'Summer sale',
            'trigger' => 'code',
            'code' => 'summer15',
            'discount_type' => 'percentage',
            'discount_value' => '15',
            'scope' => 'order',
            'display' => 'checkout',
            'is_active' => '1',
            ...$overrides,
        ];
    }

    public function test_admin_creates_a_promo_code_that_works_in_the_bag(): void
    {
        $this->get(route('admin.promotions.create'))->assertOk()->assertSee('Add a promotion');

        $this->post(route('admin.promotions.store'), $this->form())
            ->assertRedirect(route('admin.promotions.index'))
            ->assertSessionHas('status', '“Summer sale” was added.');

        $promotion = Promotion::query()->sole();
        $this->assertSame('SUMMER15', $promotion->code);
        $this->assertSame(PromotionTrigger::Code, $promotion->trigger);
        $this->assertSame(15, $promotion->discount_value);
        $this->assertTrue($promotion->is_active);

        $this->get(route('admin.promotions.index'))->assertOk()->assertSeeInOrder(['Summer sale', 'SUMMER15', '15% off', 'Active']);

        $ring = Product::factory()->create(['price' => 100000, 'stock_quantity' => 3]);
        $this->post(route('cart.items.store'), ['product_id' => $ring->id]);
        $this->post(route('cart.promo.store'), ['promo_code' => 'summer15'])
            ->assertSessionHas('status', 'The code SUMMER15 was applied: you save $150.');
    }

    public function test_product_and_category_pickers_are_searchable_and_show_photos(): void
    {
        $earrings = Category::factory()->create(['name' => 'Earrings', 'image' => 'uploads/categories/earrings.webp']);
        $product = Product::factory()->for($earrings)->create(['name' => 'Perla Drop Earrings', 'sku' => 'MC-EAR-014', 'images' => ['uploads/products/perla.webp']]);
        $promotion = Promotion::factory()->forProducts($product)->create();

        $this->get(route('admin.promotions.edit', $promotion))
            ->assertOk()
            ->assertSee('data-pick="product|products"', escape: false)
            ->assertSee('data-pick="category|categories"', escape: false)
            ->assertSee('data-search="perla drop earrings mc-ear-014 earrings"', escape: false)
            ->assertSee('data-category="'.$earrings->id.'"', escape: false)
            ->assertSee('/storage/uploads/products/perla.webp', escape: false)
            ->assertSee('/storage/uploads/categories/earrings.webp', escape: false)
            ->assertSee('See a larger photo of Perla Drop Earrings')
            ->assertSee('data-lightbox', escape: false)
            ->assertSee('id="product-pick-'.$product->id.'" name="product_ids[]" value="'.$product->id.'" class="size-4 shrink-0 accent-primary" checked', escape: false);
    }

    public function test_admin_creates_an_automatic_discount_on_categories_with_a_minimum_spend(): void
    {
        $earrings = Category::factory()->create();
        $rings = Category::factory()->create();

        $this->post(route('admin.promotions.store'), $this->form([
            'name' => 'Earrings over $500',
            'trigger' => 'automatic',
            'code' => 'IGNORED',
            'discount_type' => 'fixed',
            'discount_value' => '50',
            'minimum_subtotal' => '1,250.50',
            'scope' => 'categories',
            'category_ids' => [$earrings->id],
            'product_ids' => [Product::factory()->create()->id],
            'exclude_sale_items' => '1',
        ]))->assertRedirect(route('admin.promotions.index'));

        $promotion = Promotion::query()->sole();
        $this->assertNull($promotion->code, 'Automatic discounts have no code.');
        $this->assertSame(DiscountType::Fixed, $promotion->discount_type);
        $this->assertSame(5000, $promotion->discount_value);
        $this->assertSame(125050, $promotion->minimum_subtotal);
        $this->assertTrue($promotion->exclude_sale_items);
        $this->assertSame([$earrings->id], $promotion->categories()->pluck('categories.id')->all());
        $this->assertSame(0, $promotion->products()->count(), 'Only the chosen scope keeps its selection.');
        $this->assertNotContains($rings->id, $promotion->categories()->pluck('categories.id'));
    }

    public function test_invalid_promotions_are_refused_with_clear_messages(): void
    {
        UserPromotionCode::factory()->create(['code' => 'WELCOME-ABC123']);
        Promotion::factory()->create(['code' => 'TAKEN']);
        $existing = Promotion::query()->count();

        $this->post(route('admin.promotions.store'), $this->form(['discount_value' => '120']))
            ->assertSessionHasErrors(['discount_value' => 'The percentage must be between 1 and 100.']);

        $this->post(route('admin.promotions.store'), $this->form(['discount_type' => 'fixed', 'discount_value' => '0']))
            ->assertSessionHasErrors(['discount_value' => 'The amount must be more than $0.']);

        $this->post(route('admin.promotions.store'), $this->form(['code' => ' taken ']))
            ->assertSessionHasErrors('code');

        $this->post(route('admin.promotions.store'), $this->form(['code' => 'welcome-abc123']))
            ->assertSessionHasErrors('code');

        $this->post(route('admin.promotions.store'), $this->form(['code' => 'TWO WORDS']))
            ->assertSessionHasErrors('code');

        $this->post(route('admin.promotions.store'), $this->form(['code' => '']))
            ->assertSessionHasErrors(['code' => 'Enter the code shoppers will type.']);

        $this->post(route('admin.promotions.store'), $this->form(['scope' => 'products']))
            ->assertSessionHasErrors(['product_ids' => 'Choose at least one product.']);

        $this->post(route('admin.promotions.store'), $this->form(['starts_at' => '2027-03-10T09:00', 'ends_at' => '2027-03-01T09:00']))
            ->assertSessionHasErrors(['ends_at' => 'The end must be after the start.']);

        $this->assertSame($existing, Promotion::query()->count());
    }

    public function test_editing_keeps_the_type_and_updates_the_rest(): void
    {
        $necklace = Product::factory()->create();
        $promotion = Promotion::factory()->forCategories(Category::factory()->create())->create(['name' => 'Old', 'code' => 'OLD10']);

        $this->get(route('admin.promotions.edit', $promotion))->assertOk()->assertSee('The type cannot be changed.');

        $this->put(route('admin.promotions.update', $promotion), $this->form([
            'name' => 'Necklace week',
            'trigger' => 'automatic',
            'code' => 'necklace20',
            'discount_value' => '20',
            'scope' => 'products',
            'product_ids' => [$necklace->id],
            'display' => 'popup',
            'popup_title' => 'Necklace week',
            'starts_at' => '2027-03-01T09:00',
            'ends_at' => '2027-03-08T09:00',
        ]))->assertRedirect(route('admin.promotions.index'));

        $promotion->refresh();
        $this->assertSame(PromotionTrigger::Code, $promotion->trigger, 'The type is fixed after creation.');
        $this->assertSame('NECKLACE20', $promotion->code);
        $this->assertSame(PromotionScope::Products, $promotion->scope);
        $this->assertSame(PromotionDisplay::Popup, $promotion->display);
        $this->assertSame('Necklace week', $promotion->popup_title);
        $this->assertSame('2027-03-01 09:00', $promotion->starts_at->format('Y-m-d H:i'));
        $this->assertSame([$necklace->id], $promotion->products()->pluck('products.id')->all());
        $this->assertSame(0, $promotion->categories()->count());
    }

    public function test_only_one_welcome_offer_can_be_switched_on(): void
    {
        $running = Promotion::factory()->welcome()->create(['name' => 'Spring welcome']);

        $this->post(route('admin.promotions.store'), $this->form(['name' => 'New welcome', 'trigger' => 'welcome', 'code' => 'HELLO']))
            ->assertSessionHasErrors(['is_active' => 'Only one welcome offer can be switched on at a time. Pause “Spring welcome” first, or save this one paused.']);

        $this->post(route('admin.promotions.store'), $this->form(['name' => 'New welcome', 'trigger' => 'welcome', 'code' => 'HELLO', 'is_active' => '0', 'show_on_product_pages' => '1']))
            ->assertRedirect(route('admin.promotions.index'));

        $new = Promotion::query()->where('name', 'New welcome')->sole();
        $this->assertSame(PromotionDisplay::Popup, $new->display, 'Welcome offers always greet with a pop-up.');
        $this->assertFalse($new->show_on_product_pages, 'Personal offers are never advertised on product pages.');

        $this->patch(route('admin.promotions.activity.update', $new), ['is_active' => '1'])->assertSessionHasErrors('page');
        $this->assertFalse($new->fresh()->is_active);

        $this->patch(route('admin.promotions.activity.update', $running), ['is_active' => '0'])
            ->assertSessionHas('status', '“Spring welcome” is paused.');
        $this->patch(route('admin.promotions.activity.update', $new), ['is_active' => '1'])
            ->assertSessionHas('status', '“New welcome” is switched on.');
        $this->assertTrue($new->fresh()->is_active);
    }

    public function test_unused_promotions_can_be_deleted_but_used_ones_are_kept(): void
    {
        $unused = Promotion::factory()->create();
        $used = Promotion::factory()->create(['name' => 'Used one']);
        $used->redemptions()->create(['discount_amount' => 1500]);

        $this->get(route('admin.promotions.index'))
            ->assertSee("Delete the promotion “{$unused->name}”", escape: false)
            ->assertDontSee('Delete the promotion “Used one”', escape: false);

        $this->delete(route('admin.promotions.destroy', $unused))->assertRedirect(route('admin.promotions.index'));
        $this->assertModelMissing($unused);

        $this->delete(route('admin.promotions.destroy', $used))
            ->assertSessionHasErrors(['page' => '“Used one” has been used on orders, so it is kept for the records. Pause it instead.']);
        $this->assertModelExists($used);
    }
}
