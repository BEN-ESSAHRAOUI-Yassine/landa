<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\RentPaymentStatus;
use App\Models\RentCharge;
use App\Models\RentPayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RentPayment>
 */
class RentPaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'rent_charge_id' => RentCharge::factory(),
            'payment_date' => now()->toDateString(),
            'amount_centimes' => 100000,
            'payment_method' => PaymentMethod::Cash,
            'reference' => null,
            'notes' => null,
            'status' => RentPaymentStatus::Valid,
            'voided_at' => null,
            'void_reason' => null,
        ];
    }

    public function voided(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => RentPaymentStatus::Void,
            'voided_at' => now(),
            'void_reason' => fake()->sentence(),
        ]);
    }
}
