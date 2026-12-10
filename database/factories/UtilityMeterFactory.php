<?php

namespace Database\Factories;

use App\Enums\UtilityMeterStatus;
use App\Enums\UtilityType;
use App\Models\Property;
use App\Models\Unit;
use App\Models\UtilityMeter;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UtilityMeter>
 */
class UtilityMeterFactory extends Factory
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
            'utility_type' => UtilityType::Electricity,
            'identifier' => strtoupper(fake()->bothify('MTR-####-??')),
            'description' => null,
            'installed_on' => null,
            'status' => UtilityMeterStatus::Active,
            'notes' => null,
        ];
    }

    public function electricity(): static
    {
        return $this->state(fn (array $attributes): array => [
            'utility_type' => UtilityType::Electricity,
        ]);
    }

    public function water(): static
    {
        return $this->state(fn (array $attributes): array => [
            'utility_type' => UtilityType::Water,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => UtilityMeterStatus::Inactive,
        ]);
    }

    public function forUnit(Unit $unit): static
    {
        return $this->state(fn (array $attributes): array => [
            'property_id' => $unit->property_id,
        ])->afterCreating(function (UtilityMeter $meter) use ($unit): void {
            $meter->units()->syncWithoutDetaching([$unit->id]);
        });
    }
}
