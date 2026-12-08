<?php

namespace Database\Factories;

use App\Enums\ContractStatus;
use App\Enums\PaymentFrequency;
use App\Models\RentalContract;
use App\Models\Tenant;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RentalContract>
 */
class RentalContractFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'unit_id' => Unit::factory(),
            'tenant_id' => Tenant::factory(),
            'start_date' => now()->subMonths(3)->startOfMonth(),
            'end_date' => null,
            'monthly_rent_centimes' => fake()->numberBetween(2000, 6000) * 100,
            'deposit_centimes' => null,
            'due_day' => 5,
            'payment_frequency' => PaymentFrequency::Monthly,
            'status' => ContractStatus::Active,
            'overlap_confirmed' => false,
            'notes' => fake()->optional()->sentence(),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ContractStatus::Draft,
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ContractStatus::Completed,
            'end_date' => now()->subMonth()->endOfMonth(),
        ]);
    }

    public function terminated(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ContractStatus::Terminated,
            'terminated_at' => now()->subWeeks(2),
            'end_date' => now()->subWeeks(2),
            'termination_reason' => fake()->sentence(),
        ]);
    }

    public function withDeposit(): static
    {
        return $this->state(fn (array $attributes): array => [
            'deposit_centimes' => $attributes['monthly_rent_centimes'] * 2,
        ]);
    }
}
