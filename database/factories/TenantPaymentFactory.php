<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\TenantPaymentStatus;
use App\Models\Tenant;
use App\Models\TenantPayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenantPayment>
 */
class TenantPaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'rental_contract_id' => null,
            'unit_id' => null,
            'amount' => 100000,
            'payment_date' => now()->toDateString(),
            'payment_method' => PaymentMethod::Cash,
            'reference' => null,
            'notes' => null,
            'status' => TenantPaymentStatus::Valid,
            'voided_at' => null,
            'void_reason' => null,
        ];
    }

    public function voided(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => TenantPaymentStatus::Void,
            'voided_at' => now(),
            'void_reason' => fake()->sentence(),
        ]);
    }
}
