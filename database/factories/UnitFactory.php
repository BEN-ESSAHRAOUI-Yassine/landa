<?php

namespace Database\Factories;

use App\Enums\UnitStatus;
use App\Models\Property;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Unit>
 */
class UnitFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'name' => 'Unité '.fake()->unique()->numberBetween(1, 999),
            'floor' => (string) fake()->numberBetween(0, 8),
            'description' => fake()->optional()->sentence(),
            'monthly_rent_centimes' => fake()->numberBetween(1500, 8000) * 100,
            'status' => UnitStatus::Vacant,
            'notes' => fake()->optional()->sentence(),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => UnitStatus::Inactive,
        ]);
    }

    public function withoutRent(): static
    {
        return $this->state(fn (array $attributes): array => [
            'monthly_rent_centimes' => null,
        ]);
    }
}
