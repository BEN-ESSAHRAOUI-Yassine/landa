<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\UtilityPaymentStatus;
use App\Models\UtilityBill;
use App\Models\UtilityPayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UtilityPayment>
 */
class UtilityPaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'utility_bill_id' => UtilityBill::factory(),
            'payment_date' => now()->toDateString(),
            'amount_centimes' => 100000,
            'payment_method' => PaymentMethod::Cash,
            'reference' => null,
            'notes' => null,
            'status' => UtilityPaymentStatus::Valid,
            'voided_at' => null,
            'void_reason' => null,
        ];
    }

    public function voided(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => UtilityPaymentStatus::Void,
            'voided_at' => now(),
            'void_reason' => fake()->sentence(),
        ]);
    }
}
