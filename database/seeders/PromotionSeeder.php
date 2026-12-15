<?php

namespace Database\Seeders;

use App\Enums\DiscountType;
use App\Enums\PromotionDisplay;
use App\Enums\PromotionScope;
use App\Enums\PromotionTrigger;
use App\Models\Category;
use App\Models\Promotion;
use Illuminate\Database\Seeder;

/**
 * Demo promotions, one of each kind. Safe to run repeatedly; rows are matched on name.
 * Requires the CatalogSeeder (the earrings offer targets that category).
 */
class PromotionSeeder extends Seeder
{
    public function run(): void
    {
        $earrings = Category::query()->where('slug', 'earrings')->first();

        Promotion::updateOrCreate(['name' => 'Earrings week'], [
            'trigger' => PromotionTrigger::Code,
            'code' => 'EARS15',
            'discount_type' => DiscountType::Percentage,
            'discount_value' => 15,
            'scope' => $earrings ? PromotionScope::Categories : PromotionScope::Order,
            'display' => PromotionDisplay::Checkout,
            'show_on_product_pages' => true,
            'exclude_sale_items' => true,
            'is_active' => true,
        ])->categories()->sync($earrings ? [$earrings->id] : []);

        Promotion::updateOrCreate(['name' => 'Spend $2,500, save $150'], [
            'trigger' => PromotionTrigger::Automatic,
            'code' => null,
            'discount_type' => DiscountType::Fixed,
            'discount_value' => 15000,
            'scope' => PromotionScope::Order,
            'display' => PromotionDisplay::Checkout,
            'minimum_subtotal' => 250000,
            'show_on_product_pages' => false,
            'is_active' => true,
        ]);

        Promotion::updateOrCreate(['name' => 'Welcome offer'], [
            'trigger' => PromotionTrigger::Welcome,
            'code' => 'WELCOME',
            'discount_type' => DiscountType::Percentage,
            'discount_value' => 10,
            'scope' => PromotionScope::Order,
            'display' => PromotionDisplay::Popup,
            'popup_title' => 'A gift for your first piece',
            'popup_message' => 'Enjoy 10% off your first order, with a code made just for you.',
            'usage_limit_per_user' => 1,
            'is_active' => true,
        ]);
    }
}
