<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * A placed order with one to three items; totals are worked out from the items.
 *
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference' => 'MC-'.Str::upper(Str::random(8)),
            'user_id' => null,
            'email' => fake()->safeEmail(),
            'customer_name' => fake()->name(),
            'subtotal' => 0,
            'discount' => 0,
            'total' => 0,
            'placed_at' => fake()->dateTimeBetween('-30 days'),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Order $order): void {
            if ($order->items()->exists()) {
                return;
            }

            $products = Product::factory()->count(fake()->numberBetween(1, 3))->create();

            foreach ($products as $product) {
                $quantity = fake()->numberBetween(1, 2);
                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'sku' => $product->sku,
                    'unit_price' => $product->price,
                    'quantity' => $quantity,
                    'line_total' => $product->price * $quantity,
                ]);
            }

            $subtotal = (int) $order->items()->sum('line_total');
            $order->update(['subtotal' => $subtotal, 'total' => max(0, $subtotal - $order->discount)]);
        });
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => ['paid_at' => now()->subDays(2)]);
    }

    public function shipped(): static
    {
        return $this->paid()->state(fn (array $attributes) => ['shipped_at' => now()->subDay()]);
    }

    public function delivered(): static
    {
        return $this->shipped()->state(fn (array $attributes) => ['delivered_at' => now()]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => ['cancelled_at' => now()]);
    }
}
