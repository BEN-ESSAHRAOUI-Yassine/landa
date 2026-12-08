<?php

namespace Database\Factories;

use App\Enums\PropertyType;
use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Property>
 */
class PropertyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Immeuble '.fake()->unique()->numberBetween(1, 999),
            'type' => fake()->randomElement(PropertyType::cases()),
            'address' => fake()->streetAddress(),
            'city' => fake()->randomElement([
                'Casablanca',
                'Rabat',
                'Marrakech',
                'Fès',
                'Tanger',
                'Agadir',
                'Meknès',
                'Oujda',
            ]),
            'postal_code' => fake()->numerify('#####'),
            'description' => fake()->optional()->sentence(),
            'notes' => fake()->optional()->sentence(),
            'archived_at' => null,
        ];
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes): array => [
            'archived_at' => now(),
        ]);
    }
}
