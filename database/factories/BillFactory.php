<?php

namespace Database\Factories;

use App\Models\Bill;
use App\Models\BillCategory;
use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bill>
 */
class BillFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'bill_category_id' => BillCategory::factory(),
            'property_id' => Property::factory(),
            'unit_id' => null,
            'supplier' => fake()->company(),
            'title' => fake()->sentence(3),
            'description' => null,
            'amount' => 30000,
            'period_start' => now()->startOfMonth()->toDateString(),
            'period_end' => now()->endOfMonth()->toDateString(),
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(10)->toDateString(),
            'consumption' => null,
            'unit_of_measure' => null,
            'utility_meter_id' => null,
            'meter_reading_id' => null,
            'paid_to_supplier' => false,
            'supplier_payment_date' => null,
            'supplier_payment_method' => null,
            'supplier_reference' => null,
            'notes' => null,
            'archived_at' => null,
        ];
    }

    public function unknownAmount(): static
    {
        return $this->state(fn (array $attributes): array => ['amount' => null]);
    }

    public function paidToSupplier(): static
    {
        return $this->state(fn (array $attributes): array => [
            'paid_to_supplier' => true,
            'supplier_payment_date' => now()->toDateString(),
        ]);
    }

    public function forProperty(Property $property): static
    {
        return $this->state(fn (array $attributes): array => [
            'property_id' => $property->id,
            'unit_id' => null,
        ]);
    }
}
