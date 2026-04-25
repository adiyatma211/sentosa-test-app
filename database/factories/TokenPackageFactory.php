<?php

namespace Database\Factories;

use App\Models\TokenPackage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TokenPackage>
 */
class TokenPackageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->regexify('[A-Z]{4}-[0-9]{2}'),
            'name' => fake()->words(3, true),
            'description' => fake()->optional()->sentence(),
            'token_amount' => fake()->numberBetween(50, 500),
            'price_amount' => fake()->numberBetween(10000, 150000),
            'price_currency' => 'IDR',
            'display_order' => fake()->numberBetween(1, 20),
            'status' => TokenPackage::STATUS_DRAFT,
        ];
    }

    public function active(): static
    {
        return $this->state(fn () => ['status' => TokenPackage::STATUS_ACTIVE]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['status' => TokenPackage::STATUS_INACTIVE]);
    }

    public function archived(): static
    {
        return $this->state(fn () => ['status' => TokenPackage::STATUS_ARCHIVED]);
    }
}
