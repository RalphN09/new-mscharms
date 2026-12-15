<?php

namespace Database\Factories;

use App\Models\Promotion;
use App\Models\User;
use App\Models\UserPromotionCode;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<UserPromotionCode>
 */
class UserPromotionCodeFactory extends Factory
{
    /**
     * Define the model's default state: an unredeemed personal welcome code.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'promotion_id' => Promotion::factory()->welcome(Str::upper(fake()->unique()->lexify('WELCOME????'))),
            'user_id' => User::factory(),
            'code' => 'WELCOME-'.Str::upper(Str::random(6)),
        ];
    }

    public function redeemed(): static
    {
        return $this->state(['redeemed_at' => now()->subDay()]);
    }
}
