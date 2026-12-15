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
            'Our collections',
            'Three gold rings resting in a cream jewelry box',
            'New arrivals',
            'Gifts they will keep forever',
            'First access, quietly delivered',
        ]);
        $response->assertDontSee('Signature collections');
        $response->assertDontSee('Made slowly, by hand');
    }

    public function test_homepage_lists_catalog_from_the_database(): void
    {
        $response = $this->get(route('home'));

        $response->assertViewHas('products', fn (Collection $products): bool => $products->count() === 8
            && $products->first()->slug === 'aurelia-solitaire-ring');
        $response->assertViewHas('categories', fn (Collection $categories): bool => $categories->pluck('products_count', 'name')->all() === ['Rings' => 2, 'Necklaces' => 1, 'Earrings' => 3, 'Bracelets' => 2]);
        $response->assertViewMissing('collections');
        $response->assertSee('href="'.route('collections').'"', escape: false);
        $response->assertSee('href="'.route('categories.show', 'rings').'"', escape: false);
        $response->assertSee('Aurelia Solitaire Ring');
        $response->assertSee('$3,450');
        $response->assertSee(route('products.show', 'aurelia-solitaire-ring'), escape: false);
    }

    public function test_hero_button_leads_to_the_collections_page(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder(['Light, held in gold', 'href="'.route('collections').'"', 'Discover the collection'], escape: false);
    }

    public function test_draft_products_are_not_listed(): void
    {
        Product::factory()->draft()->create(['name' => 'Hidden Draft Ring']);

        $this->get(route('home'))
            ->assertDontSee('Hidden Draft Ring')
            ->assertViewHas('categories', fn (Collection $categories): bool => $categories->sum('products_count') === 8);
    }
}
