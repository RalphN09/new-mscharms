<?php

namespace Tests\Feature;

use Tests\TestCase;

class ProductPageTest extends TestCase
{
    public function test_product_page_shows_core_product_information(): void
    {
        $response = $this->get(route('products.show', 'aurelia-solitaire-ring'));

        $response->assertOk();
        $response->assertViewIs('products.show');
        $response->assertSee('<title>Aurelia Solitaire Ring', escape: false);
        $response->assertSeeInOrder(['Home', 'Rings', 'Aurelia Solitaire Ring']);
        $response->assertSee('$3,450');
        $response->assertSeeInOrder(['Category', 'Rings', 'Collection', 'Minuit', 'Reference', 'MC-RG-1042']);
        $response->assertSee('In stock');
        $response->assertSee('Add to bag');
        $response->assertSee('Ring size');
        $response->assertSee('18k yellow gold');
    }

    public function test_low_stock_products_show_remaining_quantity(): void
    {
        $this->get(route('products.show', 'perla-drop-earrings'))
            ->assertOk()
            ->assertSee('Only 2 left')
            ->assertSee('Add to bag')
            ->assertDontSee('Ring size');
    }

    public function test_sold_out_products_cannot_be_added_to_bag(): void
    {
        $this->get(route('products.show', 'soleil-signet-ring'))
            ->assertOk()
            ->assertSee('Sold out')
            ->assertSee("Notify me when it's back", escape: false)
            ->assertDontSee('Add to bag');
    }

    public function test_sale_products_show_sale_and_original_price(): void
    {
        $this->get(route('products.show', 'lune-pearl-pendant'))
            ->assertOk()
            ->assertSeeInOrder(['Sale price', '$640', 'Original price', '$780']);
    }

    public function test_related_products_exclude_current_and_prefer_same_category(): void
    {
        $response = $this->get(route('products.show', 'aurelia-solitaire-ring'));

        $response->assertViewHas('related', function (array $related): bool {
            $slugs = array_column($related, 'slug');

            return count($related) === 4
                && ! in_array('aurelia-solitaire-ring', $slugs, true)
                && $slugs[0] === 'soleil-signet-ring';
        });
    }

    public function test_unknown_product_returns_not_found(): void
    {
        $this->get(route('products.show', 'does-not-exist'))->assertNotFound();
    }

    public function test_homepage_cards_link_to_product_pages(): void
    {
        $this->get(route('home'))
            ->assertSee(route('products.show', 'aurelia-solitaire-ring'), escape: false)
            ->assertSee(route('products.show', 'maille-chain-bracelet'), escape: false);
    }
}
