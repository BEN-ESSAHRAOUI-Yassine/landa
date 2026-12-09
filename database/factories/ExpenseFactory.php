<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Property;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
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
            'unit_id' => null,
            'expense_category_id' => ExpenseCategory::factory(),
            'description' => fake()->sentence(4),
            'amount_centimes' => 45000,
            'expense_date' => now()->toDateString(),
            'is_paid' => false,
            'payment_date' => null,
            'payment_method' => null,
            'payment_reference' => null,
            'notes' => null,
            'archived_at' => null,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_paid' => true,
            'payment_date' => now()->toDateString(),
            'payment_method' => PaymentMethod::Cash,
        ]);
    }

    public function unpaid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_paid' => false,
            'payment_date' => null,
            'payment_method' => null,
        ]);
    }

    public function unknownAmount(): static
    {
        return $this->state(fn (array $attributes): array => [
            'amount_centimes' => null,
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes): array => [
            'archived_at' => now(),
        ]);
    }

    public function forProperty(Property $property): static
    {
        return $this->state(fn (array $attributes): array => [
            'property_id' => $property->id,
            'unit_id' => null,
        ]);
    }

    public function forUnit(Unit $unit): static
    {
        return $this->state(fn (array $attributes): array => [
            'property_id' => $unit->property_id,
            'unit_id' => $unit->id,
        ]);
    }
}
