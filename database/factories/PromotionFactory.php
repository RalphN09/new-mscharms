<?php

namespace Database\Factories;

use App\Enums\DiscountType;
use App\Enums\PromotionDisplay;
use App\Enums\PromotionScope;
use App\Enums\PromotionTrigger;
use App\Models\Category;
use App\Models\Product;
use App\Models\Promotion;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Promotion>
 */
class PromotionFactory extends Factory
{
    /**
     * Define the model's default state: a live 10% public code on the whole order, shown at checkout.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => Str::title(fake()->words(2, true)).' offer',
            'code' => Str::upper(fake()->unique()->lexify('????')).fake()->numberBetween(10, 99),
            'trigger' => PromotionTrigger::Code,
            'discount_type' => DiscountType::Percentage,
            'discount_value' => 10,
            'scope' => PromotionScope::Order,
            'display' => PromotionDisplay::Checkout,
            'is_active' => true,
        ];
    }

    public function percentage(int $percent): static
    {
        return $this->state(['discount_type' => DiscountType::Percentage, 'discount_value' => $percent]);
    }

    /**
     * @param  int  $cents  Amount off, in cents.
     */
    public function fixed(int $cents): static
    {
        return $this->state(['discount_type' => DiscountType::Fixed, 'discount_value' => $cents]);
    }

    /**
     * @param  iterable<Product>|Product  $products
     */
    public function forProducts(iterable|Product $products): static
    {
        return $this->state(['scope' => PromotionScope::Products])
            ->afterCreating(fn (Promotion $promotion) => $promotion->products()->attach(collect($products instanceof Product ? [$products] : $products)->pluck('id')->all()));
    }

    /**
     * @param  iterable<Category>|Category  $categories
     */
    public function forCategories(iterable|Category $categories): static
    {
        return $this->state(['scope' => PromotionScope::Categories])
            ->afterCreating(fn (Promotion $promotion) => $promotion->categories()->attach(collect($categories instanceof Category ? [$categories] : $categories)->pluck('id')->all()));
    }

    public function automatic(): static
    {
        return $this->state(['trigger' => PromotionTrigger::Automatic, 'code' => null]);
    }

    public function welcome(string $prefix = 'WELCOME'): static
    {
        return $this->state(['trigger' => PromotionTrigger::Welcome, 'code' => $prefix, 'display' => PromotionDisplay::Popup]);
    }

    public function popup(): static
    {
        return $this->state([
            'display' => PromotionDisplay::Popup,
            'popup_title' => 'A little something for you',
            'popup_message' => 'Enjoy a saving on your next piece.',
        ]);
    }

    public function scheduled(): static
    {
        return $this->state(['starts_at' => now()->addWeek(), 'ends_at' => now()->addWeeks(2)]);
    }

    public function expired(): static
    {
        return $this->state(['starts_at' => now()->subMonth(), 'ends_at' => now()->subDay()]);
    }

    public function paused(): static
    {
        return $this->state(['is_active' => false]);
    }

    public function excludingSaleItems(): static
    {
        return $this->state(['exclude_sale_items' => true]);
    }
}
