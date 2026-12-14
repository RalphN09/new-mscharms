<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\CatalogSeeder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
    }

    public function test_homepage_renders_storefront_sections(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertViewIs('home');
        $response->assertSeeInOrder([
            'Light, held in gold',
            'Signature collections',
            'Made slowly, by hand',
            'New arrivals',
            'Gifts they will keep forever',
            'Shop by category',
            'First access, quietly delivered',
        ]);
    }

    public function test_homepage_lists_catalog_from_the_database(): void
    {
        $response = $this->get(route('home'));

        $response->assertViewHas('products', fn (Collection $products): bool => $products->count() === 8
            && $products->first()->slug === 'aurelia-solitaire-ring');
        $response->assertViewHas('categories', fn (Collection $categories): bool => $categories->pluck('name')->all() === ['Rings', 'Necklaces', 'Earrings', 'Bracelets']);
        $response->assertViewHas('collections', fn (array $collections): bool => array_column($collections, 'pieces', 'name') === ['Perla' => 2, 'Soleil' => 3, 'Minuit' => 3]);
        $response->assertSee('Aurelia Solitaire Ring');
        $response->assertSee('$3,450');
        $response->assertSee(route('products.show', 'aurelia-solitaire-ring'), escape: false);
    }

    public function test_draft_products_are_not_listed(): void
    {
        Product::factory()->draft()->create(['name' => 'Hidden Draft Ring']);

        $this->get(route('home'))->assertDontSee('Hidden Draft Ring');
    }
}
