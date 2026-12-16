<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_page_shows_core_product_information(): void
    {
        $rings = Category::factory()->create(['name' => 'Rings']);
        $product = Product::factory()->for($rings)->withSizes()->create([
            'name' => 'Aurelia Solitaire Ring',
            'sku' => 'MC-RG-1042',
            'collection' => 'Minuit',
            'price' => 345000,
            'stock_quantity' => 12,
            'details' => ['Metal' => '18k yellow gold'],
        ]);

        $response = $this->get(route('products.show', $product));

        $response->assertOk();
        $response->assertViewIs('products.show');
        $response->assertSee('<title>Aurelia Solitaire Ring', escape: false);
        $response->assertSeeInOrder(['Home', 'Rings', 'Aurelia Solitaire Ring']);
        $response->assertSee('$3,450');
        $response->assertSeeInOrder(['Category', 'Rings', 'Collection', 'Minuit', 'Reference', 'MC-RG-1042']);
        $response->assertSee('In stock');
        $response->assertSee('Add to bag');
        $response->assertSee('Ring size');
        $response->assertSee('Description');
        $response->assertDontSee('18k yellow gold');
        $response->assertDontSee('Details &amp; materials', escape: false);
        $response->assertDontSee('Shipping &amp; returns', escape: false);
    }

    public function test_low_stock_products_show_remaining_quantity(): void
    {
        $product = Product::factory()->lowStock(2)->create();

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Only 2 left')
            ->assertSee('Add to bag')
            ->assertDontSee('Ring size');
    }

    public function test_sold_out_products_cannot_be_added_to_bag(): void
    {
        $product = Product::factory()->soldOut()->create();

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Sold out')
            ->assertSee('badge-muted', escape: false)
            ->assertSee("Notify me when it's back", escape: false)
            ->assertDontSee('Add to bag');
    }

    public function test_sale_products_show_sale_and_original_price(): void
    {
        $product = Product::factory()->onSale(price: 64000, compareAtPrice: 78000)->create();

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('>Sale<', escape: false)
            ->assertSeeInOrder(['Sale price', '$640', 'Original price', '$780']);
    }

    public function test_recently_published_products_are_badged_new(): void
    {
        $product = Product::factory()->newArrival()->create();

        $this->get(route('products.show', $product))->assertSee('>New<', escape: false);
    }

    public function test_related_products_exclude_current_and_prefer_same_category(): void
    {
        $rings = Category::factory()->create();
        $product = Product::factory()->for($rings)->create(['collection' => 'Minuit']);
        $sameCategory = Product::factory()->for($rings)->create(['collection' => 'Perla', 'published_at' => now()->subYear()]);
        $sameCollection = Product::factory()->create(['collection' => 'Minuit', 'published_at' => now()->subMonths(6)]);
        $other = Product::factory()->count(3)->create(['collection' => 'Soleil']);
        Product::factory()->for($rings)->draft()->create();

        $response = $this->get(route('products.show', $product));

        $response->assertViewHas('related', fn (Collection $related): bool => $related->count() === 4
            && ! $related->contains($product)
            && $related->first()->is($sameCategory)
            && $related->get(1)->is($sameCollection)
            && $related->every(fn (Product $item): bool => $item->isPublished()));
    }

    public function test_draft_products_return_not_found(): void
    {
        $product = Product::factory()->draft()->create();

        $this->get(route('products.show', $product))->assertNotFound();
    }

    public function test_unknown_product_returns_not_found(): void
    {
        $this->get('/products/does-not-exist')->assertNotFound();
    }
}
