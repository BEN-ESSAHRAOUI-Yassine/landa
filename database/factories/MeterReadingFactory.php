<?php

namespace Database\Factories;

use App\Models\MeterReading;
use App\Models\UtilityMeter;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MeterReading>
 */
class MeterReadingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'utility_meter_id' => UtilityMeter::factory(),
            'reading_date' => now()->toDateString(),
            'reading_value' => fake()->numberBetween(100, 10000),
            'notes' => null,
        ];
    }
}
