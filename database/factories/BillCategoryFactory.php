<?php

namespace Database\Factories;

use App\Enums\UtilityType;
use App\Models\BillCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BillCategory>
 */
class BillCategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->bothify('Catégorie ####'),
            'description' => null,
            'utility_type' => null,
            'icon' => null,
            'color' => null,
            'archived_at' => null,
        ];
    }

    public function water(): static
    {
        return $this->state(fn (array $attributes): array => [
            'utility_type' => UtilityType::Water,
        ]);
    }

    public function electricity(): static
    {
        return $this->state(fn (array $attributes): array => [
            'utility_type' => UtilityType::Electricity,
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes): array => ['archived_at' => now()]);
    }
}
