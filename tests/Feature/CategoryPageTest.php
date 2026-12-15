<?php

namespace Tests\Feature;

use App\Http\Controllers\CategoryController;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class CategoryPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_page_lists_its_published_products_newest_first(): void
    {
        $rings = Category::factory()->create(['name' => 'Rings', 'slug' => 'rings', 'description' => 'Solitaires, bands and signets.']);
        Product::factory()->for($rings)->create(['name' => 'Older Signet Ring', 'published_at' => now()->subDays(20)]);
        Product::factory()->for($rings)->create(['name' => 'Newest Solitaire Ring', 'published_at' => now()->subDay()]);

        $response = $this->get(route('categories.show', $rings));

        $response->assertOk();
        $response->assertViewIs('categories.show');
        $response->assertSee('<title>Rings', escape: false);
        $response->assertSee('Solitaires, bands and signets.');
        $response->assertSee('2 pieces');
        $response->assertSeeInOrder(['Home', 'Rings']);
        $response->assertSeeInOrder(['Newest Solitaire Ring', 'Older Signet Ring']);
    }

    public function test_other_categories_drafts_and_scheduled_products_are_not_listed(): void
    {
        $rings = Category::factory()->create(['name' => 'Rings']);
        Product::factory()->for($rings)->create(['name' => 'Live Band Ring']);
        Product::factory()->for($rings)->draft()->create(['name' => 'Hidden Draft Ring']);
        Product::factory()->for($rings)->create(['name' => 'Scheduled Ring', 'published_at' => now()->addWeek()]);
        Product::factory()->for(Category::factory()->create(['name' => 'Necklaces']))->create(['name' => 'Lune Pendant']);

        $this->get(route('categories.show', $rings))
            ->assertOk()
            ->assertSee('Live Band Ring')
            ->assertSee('1 piece')
            ->assertDontSee('Hidden Draft Ring')
            ->assertDontSee('Scheduled Ring')
            ->assertDontSee('Lune Pendant');
    }

    public function test_listing_is_paginated(): void
    {
        $rings = Category::factory()->create();
        Product::factory()->for($rings)->count(CategoryController::PER_PAGE + 1)->create();

        $this->get(route('categories.show', $rings))
            ->assertOk()
            ->assertViewHas('products', fn (LengthAwarePaginator $products): bool => $products->count() === CategoryController::PER_PAGE
                && $products->total() === CategoryController::PER_PAGE + 1)
            ->assertSee('rel="next"', escape: false);

        $this->get(route('categories.show', [$rings, 'page' => 2]))
            ->assertOk()
            ->assertViewHas('products', fn (LengthAwarePaginator $products): bool => $products->count() === 1)
            ->assertSee('rel="prev"', escape: false);
    }

    public function test_empty_category_shows_a_friendly_message(): void
    {
        $necklaces = Category::factory()->create(['name' => 'Necklaces']);

        $this->get(route('categories.show', $necklaces))
            ->assertOk()
            ->assertSee('0 pieces')
            ->assertSee('There is nothing in necklaces just yet.');
    }

    public function test_unknown_category_returns_not_found(): void
    {
        $this->get('/categories/does-not-exist')->assertNotFound();
    }

    public function test_storefront_links_to_category_pages(): void
    {
        $rings = Category::factory()->create(['name' => 'Rings', 'slug' => 'rings']);
        $product = Product::factory()->for($rings)->create();
        $ringsUrl = 'href="'.route('categories.show', 'rings').'"';

        $this->get(route('home'))->assertOk()->assertSee($ringsUrl, escape: false);
        $this->get(route('products.show', $product))->assertOk()->assertSee($ringsUrl, escape: false);
        $this->get(route('categories.show', $rings))
            ->assertSeeInOrder([$ringsUrl, 'aria-current="page"', 'Rings'], escape: false);
    }
}
