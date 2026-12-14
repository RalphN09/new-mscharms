<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state: published two months ago, in stock, full price.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = Str::title(fake()->unique()->words(3, true));

        return [
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'sku' => 'MC-'.fake()->unique()->bothify('??-####'),
            'collection' => fake()->randomElement(['Perla', 'Soleil', 'Minuit']),
            'summary' => fake()->sentence(),
            'description' => fake()->paragraph(),
            'details' => ['Metal' => '18k yellow gold'],
            'sizes' => null,
            'images' => ['1598560917807-1bae44bd2be8', '1762505464446-c0760d740aee'],
            'price' => fake()->numberBetween(200, 5000) * 100,
            'compare_at_price' => null,
            'stock_quantity' => fake()->numberBetween(8, 20),
            'published_at' => now()->subMonths(2),
        ];
    }

    public function soldOut(): static
    {
        return $this->state(['stock_quantity' => 0]);
    }

    public function lowStock(int $quantity = 2): static
    {
        return $this->state(['stock_quantity' => $quantity]);
    }

    public function onSale(int $price = 64000, int $compareAtPrice = 78000): static
    {
        return $this->state(['price' => $price, 'compare_at_price' => $compareAtPrice]);
    }

    public function newArrival(): static
    {
        return $this->state(['published_at' => now()->subDays(3)]);
    }

    public function draft(): static
    {
        return $this->state(['published_at' => null]);
    }

    /**
     * @param  list<string>  $sizes
     */
    public function withSizes(array $sizes = ['5', '6', '7', '8']): static
    {
        return $this->state(['sizes' => $sizes]);
    }
}
