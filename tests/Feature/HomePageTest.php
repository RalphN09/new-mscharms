<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomePageTest extends TestCase
{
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

    public function test_homepage_lists_sample_collections_and_products(): void
    {
        $response = $this->get(route('home'));

        $response->assertViewHas('collections', fn (array $collections): bool => count($collections) === 3);
        $response->assertViewHas('products', fn (array $products): bool => count($products) === 8);
        $response->assertViewHas('categories', fn (array $categories): bool => count($categories) === 4);
        $response->assertSee('Aurelia Solitaire Ring');
        $response->assertSee('$3,450');
    }

    public function test_sale_products_show_original_and_sale_prices(): void
    {
        $response = $this->get(route('home'));

        $response->assertSeeInOrder(['Lune Pearl Pendant', '$640', '$780'], escape: false);
    }
}
