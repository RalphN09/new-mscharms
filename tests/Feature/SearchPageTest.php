<?php

namespace Tests\Feature;

use App\Http\Controllers\SearchController;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Tests\TestCase;

class SearchPageTest extends TestCase
{
    use RefreshDatabase;

    private Category $rings;

    private Category $earrings;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rings = Category::factory()->create(['name' => 'Rings', 'slug' => 'rings', 'position' => 1]);
        $this->earrings = Category::factory()->create(['name' => 'Earrings', 'slug' => 'earrings', 'position' => 2]);
    }

    public function test_search_page_without_a_query_lists_every_published_product(): void
    {
        Product::factory()->for($this->rings)->create(['name' => 'Aurelia Solitaire Ring']);
        Product::factory()->for($this->earrings)->create(['name' => 'Perla Drop Earrings']);
        Product::factory()->for($this->rings)->draft()->create(['name' => 'Hidden Draft Ring']);

        $this->get(route('search'))
            ->assertOk()
            ->assertViewIs('search')
            ->assertSee('<title>Search', escape: false)
            ->assertSee('2 pieces to explore')
            ->assertSee('Aurelia Solitaire Ring')
            ->assertSee('Perla Drop Earrings')
            ->assertDontSee('Hidden Draft Ring')
            ->assertViewHas('sorts', fn (array $sorts): bool => ! array_key_exists('relevance', $sorts));
    }

    public function test_every_word_must_match_a_text_column_or_the_category_name(): void
    {
        Product::factory()->for($this->rings)->create(['name' => 'Aurelia Solitaire', 'description' => 'A brilliant diamond in yellow gold.']);
        Product::factory()->for($this->earrings)->create(['name' => 'Laurel Studs', 'description' => 'Diamonds set in white gold.']);
        Product::factory()->for($this->earrings)->create(['name' => 'Perla Drops', 'description' => 'Cultured pearls on gold hooks.', 'sku' => 'MC-ER-2210']);

        $this->get(route('search', ['q' => 'diamond rings']))
            ->assertOk()
            ->assertSee('1 result for', escape: false)
            ->assertSee('Aurelia Solitaire')
            ->assertDontSee('Laurel Studs');

        $this->get(route('search', ['q' => 'DIAMONDS']))
            ->assertSee('Aurelia Solitaire')
            ->assertSee('Laurel Studs')
            ->assertDontSee('Perla Drops');

        $this->get(route('search', ['q' => 'mc-er-2210']))
            ->assertSee('Perla Drops')
            ->assertDontSee('Laurel Studs');
    }

    public function test_words_match_from_the_start_of_a_word(): void
    {
        Product::factory()->for($this->rings)->create(['name' => 'Soleil Signet', 'description' => 'Engraved gold.']);
        Product::factory()->for($this->earrings)->create(['name' => 'Perla Drop Earrings', 'description' => 'Pearl drops.']);

        $this->get(route('search', ['q' => 'rings']))
            ->assertSee('Soleil Signet')
            ->assertDontSee('Perla Drop Earrings');

        $this->get(route('search', ['q' => 'earring']))
            ->assertSee('Perla Drop Earrings')
            ->assertDontSee('Soleil Signet');
    }

    public function test_wildcards_in_the_query_are_not_treated_as_patterns(): void
    {
        Product::factory()->create(['name' => 'Aurelia Solitaire']);

        $this->get(route('search', ['q' => '%']))->assertOk()->assertSee('Aurelia Solitaire');
        $this->get(route('search', ['q' => '%_%xyz']))->assertOk()->assertSee('No results for');
    }

    public function test_best_match_lists_name_matches_before_description_matches(): void
    {
        Product::factory()->create(['name' => 'Riviera Bracelet', 'description' => 'Pairs with any pearl.', 'published_at' => now()->subDay()]);
        Product::factory()->create(['name' => 'Lune Pearl Pendant', 'description' => 'A single pearl.', 'published_at' => now()->subYear()]);

        $this->get(route('search', ['q' => 'pearl']))
            ->assertOk()
            ->assertSeeInOrder(['Lune Pearl Pendant', 'Riviera Bracelet']);

        $this->get(route('search', ['q' => 'pearl', 'sort' => 'newest']))
            ->assertSeeInOrder(['Riviera Bracelet', 'Lune Pearl Pendant']);
    }

    public function test_filters_narrow_results_by_category_price_stock_and_sale(): void
    {
        Product::factory()->for($this->rings)->create(['name' => 'Gold Signet', 'price' => 115000]);
        Product::factory()->for($this->rings)->soldOut()->create(['name' => 'Sold Out Band', 'price' => 90000]);
        Product::factory()->for($this->earrings)->onSale(price: 64000, compareAtPrice: 78000)->create(['name' => 'Sale Hoops']);
        Product::factory()->for($this->earrings)->create(['name' => 'Diamond Studs', 'price' => 275000]);

        $this->get(route('search', ['category' => ['rings']]))
            ->assertSee('Gold Signet')->assertSee('Sold Out Band')->assertDontSee('Sale Hoops');

        $this->get(route('search', ['price' => 'under-1000']))
            ->assertSee('Sold Out Band')->assertSee('Sale Hoops')->assertDontSee('Gold Signet')->assertDontSee('Diamond Studs');

        $this->get(route('search', ['category' => ['rings'], 'in_stock' => 1]))
            ->assertSee('Gold Signet')->assertDontSee('Sold Out Band');

        $this->get(route('search', ['on_sale' => 1]))
            ->assertSee('Sale Hoops')->assertDontSee('Gold Signet');

        $this->get(route('search', ['category' => ['rings', 'earrings'], 'sort' => 'price-desc']))
            ->assertSeeInOrder(['Diamond Studs', 'Gold Signet', 'Sold Out Band', 'Sale Hoops']);
    }

    public function test_category_counts_follow_the_query_and_other_filters(): void
    {
        Product::factory()->for($this->rings)->count(2)->create(['description' => 'Solid gold.']);
        Product::factory()->for($this->rings)->soldOut()->create(['description' => 'Solid gold.']);
        Product::factory()->for($this->earrings)->create(['description' => 'Pearl drops.']);

        $this->get(route('search', ['q' => 'gold', 'in_stock' => 1, 'category' => ['earrings']]))
            ->assertOk()
            ->assertViewHas('categoryCounts', fn (Collection $counts): bool => (int) $counts->get($this->rings->id) === 2
                && ! $counts->has($this->earrings->id))
            ->assertSee('No results for');
    }

    public function test_active_filters_link_to_the_search_without_them(): void
    {
        Product::factory()->for($this->rings)->create();

        $this->get(route('search', ['q' => 'gold', 'category' => ['rings'], 'on_sale' => 1]))
            ->assertOk()
            ->assertViewHas('activeFilters', fn (array $chips): bool => $chips === [
                ['label' => 'Rings', 'url' => route('search', ['q' => 'gold', 'on_sale' => 1])],
                ['label' => 'On sale', 'url' => route('search', ['q' => 'gold', 'category' => ['rings']])],
            ])
            ->assertViewHas('clearFiltersUrl', route('search', ['q' => 'gold']));
    }

    public function test_unknown_or_malformed_parameters_are_ignored(): void
    {
        Product::factory()->for($this->rings)->create(['name' => 'Aurelia Solitaire']);

        $this->get('/search?q[]=ring&category[]=does-not-exist&category[][]=x&price=free&sort=cheapest&in_stock=maybe')
            ->assertOk()
            ->assertSee('Aurelia Solitaire')
            ->assertViewHas('filters', fn (array $filters): bool => $filters['q'] === ''
                && $filters['category'] === []
                && $filters['price'] === null
                && $filters['in_stock'] === false
                && $filters['sort'] === 'newest');
    }

    public function test_results_are_paginated_and_keep_the_filters(): void
    {
        Product::factory()->for($this->rings)->count(SearchController::PER_PAGE + 1)->create(['name' => 'Gold Band']);

        $this->get(route('search', ['q' => 'gold', 'category' => ['rings']]))
            ->assertOk()
            ->assertViewHas('products', fn (LengthAwarePaginator $products): bool => $products->count() === SearchController::PER_PAGE
                && $products->total() === SearchController::PER_PAGE + 1)
            ->assertSee(e(route('search', ['q' => 'gold', 'category' => ['rings'], 'page' => 2])), escape: false);
    }

    public function test_header_search_links_and_form_point_to_the_search_page(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.route('search').'"', escape: false)
            ->assertSee('action="'.route('search').'"', escape: false)
            ->assertSee('data-search-toggle', escape: false);
    }
}
