<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProductTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->actingAs(User::factory()->admin()->create());
        $this->category = Category::factory()->create(['name' => 'Earrings']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Perla Drop Earrings',
            'category_id' => $this->category->id,
            'collection' => 'Perla',
            'summary' => 'Freshwater pearls on 18k gold hooks.',
            'description' => 'Hand-set pearls that catch the light.',
            'price' => '1,250.50',
            'compare_at_price' => '',
            'sku' => 'mc-ear-014',
            'stock_quantity' => '7',
            'sizes' => ['', 'One size'],
            'details' => [['label' => 'Metal', 'value' => '18k gold'], ['label' => '', 'value' => '']],
            'new_photos' => [UploadedFile::fake()->image('pearl.jpg', 2400, 3000)],
            'is_visible' => '1',
            ...$overrides,
        ];
    }

    public function test_the_list_shows_every_product_including_hidden_ones_and_filters_them(): void
    {
        Product::factory()->for($this->category)->create(['name' => 'Visible Hoops']);
        Product::factory()->for($this->category)->draft()->create(['name' => 'Hidden Studs']);
        Product::factory()->for($this->category)->soldOut()->create(['name' => 'Gone Cuff']);

        $this->get(route('admin.products.index'))->assertOk()->assertSee('Visible Hoops')->assertSee('Hidden Studs')->assertSee('Gone Cuff');

        $this->get(route('admin.products.index', ['status' => 'hidden']))->assertSee('Hidden Studs')->assertDontSee('Visible Hoops');
        $this->get(route('admin.products.index', ['status' => 'sold-out']))->assertSee('Gone Cuff')->assertDontSee('Visible Hoops');
        $this->get(route('admin.products.index', ['q' => 'hoops']))->assertSee('Visible Hoops')->assertDontSee('Gone Cuff');
    }

    public function test_admin_creates_a_product_with_an_uploaded_photo(): void
    {
        $this->get(route('admin.products.create'))->assertOk()->assertSee('Add a product');

        $response = $this->post(route('admin.products.store'), $this->payload());

        $product = Product::query()->sole();
        $response->assertRedirect(route('admin.products.edit', $product))->assertSessionHas('status', '“Perla Drop Earrings” was added.');

        $this->assertSame('perla-drop-earrings', $product->slug);
        $this->assertSame('MC-EAR-014', $product->sku);
        $this->assertSame(125050, $product->price);
        $this->assertNull($product->compare_at_price);
        $this->assertSame(7, $product->stock_quantity);
        $this->assertSame(['One size'], $product->sizes);
        $this->assertSame(['Metal' => '18k gold'], $product->details);
        $this->assertTrue($product->isPublished());

        $this->assertCount(1, $product->images);
        $this->assertStringStartsWith('uploads/products/', $product->images[0]);
        $this->assertStringEndsWith('.webp', $product->images[0]);
        Storage::disk('public')->assertExists($product->images[0]);
        [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($product->images[0]));
        $this->assertSame([1600, 2000], [$width, $height], 'Large photos are scaled to 2000px on the long side.');

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('/storage/'.$product->images[0], escape: false);
    }

    public function test_slugs_are_unique_and_kept_when_a_product_is_renamed(): void
    {
        Product::factory()->create(['slug' => 'perla-drop-earrings']);

        $this->post(route('admin.products.store'), $this->payload());
        $product = Product::query()->where('sku', 'MC-EAR-014')->sole();
        $this->assertSame('perla-drop-earrings-2', $product->slug);

        $this->put(route('admin.products.update', $product), $this->payload(['name' => 'Perla Long Drops', 'photos' => $product->images, 'new_photos' => []]))
            ->assertRedirect(route('admin.products.edit', $product));

        $this->assertSame('Perla Long Drops', $product->fresh()->name);
        $this->assertSame('perla-drop-earrings-2', $product->fresh()->slug);
    }

    public function test_editing_a_product_never_changes_its_stock(): void
    {
        $this->post(route('admin.products.store'), $this->payload());
        $product = Product::query()->sole();

        $this->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertDontSee('name="stock_quantity"', escape: false)
            ->assertSee('Change stock')
            ->assertSee(route('admin.stock.index', ['q' => $product->sku]), escape: false);

        $product->update(['stock_quantity' => 2]);

        $this->put(route('admin.products.update', $product), $this->payload(['stock_quantity' => '50', 'photos' => $product->images, 'new_photos' => []]))
            ->assertRedirect(route('admin.products.edit', $product))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, $product->fresh()->stock_quantity);
    }

    public function test_validation_messages(): void
    {
        Product::factory()->create(['sku' => 'TAKEN-1']);
        $this->from(route('admin.products.create'));

        $this->post(route('admin.products.store'), $this->payload(['sku' => 'taken-1']))
            ->assertSessionHasErrors(['sku' => 'Another piece already uses this product code.']);
        $this->post(route('admin.products.store'), $this->payload(['price' => '12.345']))
            ->assertSessionHasErrors(['price' => 'Enter the price in dollars, e.g. 1250 or 1,250.50.']);
        $this->post(route('admin.products.store'), $this->payload(['compare_at_price' => '1000']))
            ->assertSessionHasErrors(['compare_at_price' => 'The original price must be higher than the price, or leave it empty.']);
        $this->post(route('admin.products.store'), $this->payload(['stock_quantity' => '-1']))
            ->assertSessionHasErrors(['stock_quantity' => 'Stock cannot be below 0.']);
        $this->post(route('admin.products.store'), $this->payload(['new_photos' => []]))
            ->assertSessionHasErrors(['new_photos' => 'Add at least one photo.']);
        $this->post(route('admin.products.store'), $this->payload(['new_photos' => [UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')]]))
            ->assertSessionHasErrors('new_photos.0');
        $this->post(route('admin.products.store'), $this->payload(['collection' => 'Not a collection']))
            ->assertSessionHasErrors('collection');

        $this->assertSame(1, Product::query()->count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_hiding_a_product_takes_it_off_the_storefront(): void
    {
        $product = Product::factory()->for($this->category)->create(['images' => ['1598560917807-1bae44bd2be8']]);
        $publishedAt = $product->published_at;

        $this->put(route('admin.products.update', $product), $this->payload(['photos' => $product->images, 'new_photos' => [], 'is_visible' => '0', 'sku' => $product->sku]));
        $this->assertNull($product->fresh()->published_at);
        $this->get(route('products.show', $product))->assertNotFound();

        $this->put(route('admin.products.update', $product), $this->payload(['photos' => $product->images, 'new_photos' => [], 'is_visible' => '1', 'sku' => $product->sku]));
        $this->assertTrue($product->fresh()->isPublished());
        $this->get(route('products.show', $product))->assertOk();

        $visible = $product->fresh()->published_at;
        $this->put(route('admin.products.update', $product), $this->payload(['photos' => $product->images, 'new_photos' => [], 'sku' => $product->sku]));
        $this->assertTrue($product->fresh()->published_at->equalTo($visible), 'Saving a visible piece keeps its original publish date.');
        $this->assertNotNull($publishedAt);
    }

    public function test_photos_can_be_reordered_removed_and_added(): void
    {
        $this->post(route('admin.products.store'), $this->payload([
            'new_photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png'), UploadedFile::fake()->image('c.webp')],
        ]));
        $product = Product::query()->sole();
        [$first, $second, $third] = $product->images;

        $this->put(route('admin.products.update', $product), $this->payload([
            'photos' => [$third, $first, 'uploads/products/someone-elses.webp', '../../.env'],
            'new_photos' => [UploadedFile::fake()->image('d.jpg')],
        ]))->assertSessionHasNoErrors();

        $images = $product->fresh()->images;
        $this->assertCount(3, $images);
        $this->assertSame([$third, $first], array_slice($images, 0, 2));
        Storage::disk('public')->assertMissing($second);
        Storage::disk('public')->assertExists($images[2]);
    }

    public function test_existing_unsplash_photos_keep_working(): void
    {
        $product = Product::factory()->for($this->category)->create(['images' => ['1598560917807-1bae44bd2be8']]);

        $this->get(route('admin.products.edit', $product))->assertOk()->assertSee('images.unsplash.com/photo-1598560917807-1bae44bd2be8', escape: false);

        $this->put(route('admin.products.update', $product), $this->payload(['photos' => $product->images, 'new_photos' => [], 'sku' => $product->sku]))
            ->assertSessionHasNoErrors();

        $this->assertSame(['1598560917807-1bae44bd2be8'], $product->fresh()->images);
    }

    public function test_admin_changes_category_price_and_sale_price_of_an_existing_piece(): void
    {
        $rings = Category::factory()->create(['name' => 'Rings']);
        $product = Product::factory()->for($this->category)->create(['images' => ['1598560917807-1bae44bd2be8'], 'price' => 90000]);

        $this->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('value="900"', escape: false);

        $this->put(route('admin.products.update', $product), $this->payload([
            'sku' => $product->sku,
            'photos' => $product->images,
            'new_photos' => [],
            'category_id' => $rings->id,
            'price' => '750',
            'compare_at_price' => '900',
        ]))->assertRedirect(route('admin.products.edit', $product))->assertSessionHas('status');

        $product->refresh();
        $this->assertTrue($product->category->is($rings));
        $this->assertSame(75000, $product->price);
        $this->assertSame(90000, $product->compare_at_price);
        $this->assertSame('Sale', $product->badge);

        $this->get(route('categories.show', $rings))->assertSee($product->name);
        $this->get(route('products.show', $product))->assertSee('$750')->assertSee('$900');

        $this->put(route('admin.products.update', $product), $this->payload(['sku' => $product->sku, 'photos' => $product->images, 'new_photos' => [], 'category_id' => 999]))
            ->assertSessionHasErrors('category_id');
    }

    public function test_one_click_hide_and_show_from_the_list(): void
    {
        $product = Product::factory()->for($this->category)->create(['name' => 'Perla Hoops', 'published_at' => now()->subMonths(3)]);
        $originalDate = $product->published_at;

        $this->get(route('admin.products.index'))->assertSee('Hide Perla Hoops from shoppers');

        $this->from(route('admin.products.index'))
            ->patch(route('admin.products.visibility.update', $product), ['is_visible' => '0'])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('status', '“Perla Hoops” is hidden from shoppers.');
        $this->assertNull($product->fresh()->published_at);
        $this->get(route('products.show', $product))->assertNotFound();
        $this->get(route('admin.products.index'))->assertSee('Show Perla Hoops to shoppers');

        $this->patch(route('admin.products.visibility.update', $product), ['is_visible' => '1'])
            ->assertSessionHas('status', '“Perla Hoops” is visible on the site.');
        $this->assertTrue($product->fresh()->isPublished());
        $this->get(route('products.show', $product))->assertOk();

        $visibleSince = $product->fresh()->published_at;
        $this->patch(route('admin.products.visibility.update', $product), ['is_visible' => '1']);
        $this->assertTrue($product->fresh()->published_at->equalTo($visibleSince), 'Showing a visible piece keeps its date.');
        $this->assertNotNull($originalDate);

        $this->patch(route('admin.products.visibility.update', $product), ['is_visible' => 'maybe'])
            ->assertSessionHasErrors(['is_visible' => 'Choose whether the piece is visible.']);
    }

    public function test_a_piece_saved_without_details_or_sizes_still_shows_on_the_storefront(): void
    {
        $this->post(route('admin.products.store'), $this->payload(['details' => [], 'sizes' => []]));
        $product = Product::query()->sole();

        $this->assertNull($product->details);
        $this->assertNull($product->sizes);
        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertDontSee('Details &amp; materials', escape: false);
    }
}
