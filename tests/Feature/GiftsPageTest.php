<?php

namespace Tests\Feature;

use App\Http\Controllers\GiftsController;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class GiftsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_gifts_page_lists_every_published_product_newest_first(): void
    {
        Product::factory()->create(['name' => 'Older Signet Ring', 'published_at' => now()->subDays(20)]);
        Product::factory()->create(['name' => 'Newest Pearl Pendant', 'published_at' => now()->subDay()]);
        Product::factory()->draft()->create(['name' => 'Hidden Draft Ring']);
        Product::factory()->create(['name' => 'Scheduled Ring', 'published_at' => now()->addWeek()]);

        $response = $this->get(route('gifts'));

        $response->assertOk();
        $response->assertViewIs('gifts');
        $response->assertSee('<title>Gifts', escape: false);
        $response->assertSee('2 pieces');
        $response->assertSeeInOrder(['Newest Pearl Pendant', 'Older Signet Ring']);
        $response->assertDontSee('Hidden Draft Ring');
        $response->assertDontSee('Scheduled Ring');
    }

    public function test_price_ranges_filter_by_selling_price_in_cents(): void
    {
        Product::factory()->create(['name' => 'Small Pearl Studs', 'price' => 99999]);
        Product::factory()->onSale(price: 64000, compareAtPrice: 120000)->create(['name' => 'Sale Pendant']);
        Product::factory()->create(['name' => 'Gold Signet Ring', 'price' => 100000]);
        Product::factory()->create(['name' => 'Diamond Hoops', 'price' => 249999]);
        Product::factory()->create(['name' => 'Tennis Bracelet', 'price' => 250000]);

        $this->get(route('gifts', ['price' => 'under-1000']))
            ->assertOk()
            ->assertSee('<title>Gifts under $1,000', escape: false)
            ->assertSee('Small Pearl Studs')
            ->assertSee('Sale Pendant')
            ->assertDontSee('Gold Signet Ring')
            ->assertSeeInOrder(['href="'.route('gifts', ['price' => 'under-1000']).'"', 'aria-current="page"'], escape: false);

        $this->get(route('gifts', ['price' => '1000-to-2500']))
            ->assertOk()
            ->assertSee('Gold Signet Ring')
            ->assertSee('Diamond Hoops')
            ->assertDontSee('Small Pearl Studs')
            ->assertDontSee('Tennis Bracelet');

        $this->get(route('gifts', ['price' => '2500-and-over']))
            ->assertOk()
            ->assertSee('1 piece')
            ->assertSee('Tennis Bracelet')
            ->assertDontSee('Diamond Hoops');
    }

    public function test_unknown_price_range_returns_not_found(): void
    {
        $this->get(route('gifts', ['price' => 'under-5']))->assertNotFound();
        $this->get('/gifts?price[]=under-1000')->assertNotFound();
    }

    public function test_empty_price_range_shows_a_friendly_message(): void
    {
        Product::factory()->create(['price' => 50000]);

        $this->get(route('gifts', ['price' => '2500-and-over']))
            ->assertOk()
            ->assertSee('0 pieces')
            ->assertSee('Nothing in this range just yet');
    }

    public function test_listing_is_paginated_and_keeps_the_price_range(): void
    {
        Product::factory()->count(GiftsController::PER_PAGE + 1)->create(['price' => 50000]);

        $this->get(route('gifts', ['price' => 'under-1000']))
            ->assertOk()
            ->assertViewHas('products', fn (LengthAwarePaginator $products): bool => $products->count() === GiftsController::PER_PAGE
                && $products->total() === GiftsController::PER_PAGE + 1)
            ->assertSee(e(route('gifts', ['price' => 'under-1000', 'page' => 2])), escape: false);
    }

    public function test_header_and_homepage_link_to_gifts(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.route('gifts').'"', escape: false)
            ->assertSee('href="'.route('gifts', ['price' => 'under-1000']).'"', escape: false);

        $this->get(route('gifts'))
            ->assertSeeInOrder(['href="'.route('gifts').'"', 'aria-current="page"', 'Gifts'], escape: false);
    }
}
