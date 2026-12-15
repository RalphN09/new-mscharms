<?php

namespace Tests\Feature;

use App\Http\Controllers\NewArrivalsController;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\Paginator;
use Tests\TestCase;

class NewArrivalsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_arrivals_lists_published_products_newest_first(): void
    {
        Product::factory()->create(['name' => 'Older Pearl Pendant', 'published_at' => now()->subDays(20)]);
        Product::factory()->create(['name' => 'Newest Gold Ring', 'published_at' => now()->subDay()]);
        Product::factory()->create(['name' => 'Middle Diamond Studs', 'published_at' => now()->subDays(5)]);

        $response = $this->get(route('new-arrivals'));

        $response->assertOk();
        $response->assertViewIs('new-arrivals');
        $response->assertSee('<title>New arrivals', escape: false);
        $response->assertSeeInOrder(['Home', 'New arrivals']);
        $response->assertSeeInOrder(['Newest Gold Ring', 'Middle Diamond Studs', 'Older Pearl Pendant']);
    }

    public function test_drafts_and_scheduled_products_are_not_listed(): void
    {
        Product::factory()->create(['name' => 'Live Bangle']);
        Product::factory()->draft()->create(['name' => 'Hidden Draft Ring']);
        Product::factory()->create(['name' => 'Scheduled Necklace', 'published_at' => now()->addWeek()]);

        $this->get(route('new-arrivals'))
            ->assertOk()
            ->assertSee('Live Bangle')
            ->assertDontSee('Hidden Draft Ring')
            ->assertDontSee('Scheduled Necklace');
    }

    public function test_listing_is_paginated(): void
    {
        Product::factory()->count(NewArrivalsController::PER_PAGE + 1)->create();

        $this->get(route('new-arrivals'))
            ->assertOk()
            ->assertViewHas('products', fn (Paginator $products): bool => $products->count() === NewArrivalsController::PER_PAGE
                && $products->hasMorePages())
            ->assertSee('rel="next"', escape: false);

        $this->get(route('new-arrivals', ['page' => 2]))
            ->assertOk()
            ->assertViewHas('products', fn (Paginator $products): bool => $products->count() === 1)
            ->assertSee('rel="prev"', escape: false);
    }

    public function test_empty_catalog_shows_a_friendly_message(): void
    {
        $this->get(route('new-arrivals'))
            ->assertOk()
            ->assertSee('New pieces are on their way');
    }

    public function test_storefront_navigation_links_to_new_arrivals(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.route('new-arrivals').'"', escape: false);

        $this->get(route('new-arrivals'))
            ->assertSeeInOrder(['href="'.route('new-arrivals').'"', 'aria-current="page"', 'New In'], escape: false);
    }
}
