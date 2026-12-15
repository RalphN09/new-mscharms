<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CollectionsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_collections_page_lists_every_category_in_position_order(): void
    {
        $necklaces = Category::factory()->create(['name' => 'Necklaces', 'slug' => 'necklaces', 'position' => 2]);
        $rings = Category::factory()->create(['name' => 'Rings', 'slug' => 'rings', 'position' => 1, 'description' => 'Solitaires, bands and signets.']);

        $response = $this->get(route('collections'));

        $response->assertOk();
        $response->assertViewIs('collections');
        $response->assertSee('<title>Collections', escape: false);
        $response->assertSee('Solitaires, bands and signets.');
        $response->assertSeeInOrder([
            'href="'.route('categories.show', $rings).'"',
            'href="'.route('categories.show', $necklaces).'"',
        ], escape: false);
    }

    public function test_piece_counts_only_include_published_products(): void
    {
        $rings = Category::factory()->create(['name' => 'Rings']);
        Product::factory()->for($rings)->count(2)->create();
        Product::factory()->for($rings)->draft()->create();
        Product::factory()->for($rings)->create(['published_at' => now()->addWeek()]);
        Category::factory()->create(['name' => 'Bracelets']);

        $this->get(route('collections'))
            ->assertOk()
            ->assertSeeInOrder(['2 pieces', 'Rings'])
            ->assertSeeInOrder(['0 pieces', 'Bracelets']);
    }

    public function test_empty_catalog_shows_a_friendly_message(): void
    {
        $this->get(route('collections'))
            ->assertOk()
            ->assertSee('Our collections are on their way');
    }

    public function test_header_and_category_breadcrumb_link_to_collections(): void
    {
        $rings = Category::factory()->create();
        $collectionsUrl = 'href="'.route('collections').'"';

        $this->get(route('home'))->assertSee($collectionsUrl, escape: false);
        $this->get(route('categories.show', $rings))->assertSee($collectionsUrl, escape: false);
        $this->get(route('collections'))
            ->assertSeeInOrder([$collectionsUrl, 'aria-current="page"', 'Collections'], escape: false);
    }
}
