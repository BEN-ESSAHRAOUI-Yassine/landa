<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\RentPaymentStatus;
use App\Models\RentalContract;
use App\Models\RentCharge;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<RentCharge>
 */
class RentChargeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'rental_contract_id' => RentalContract::factory(),
            'billing_month' => now()->startOfMonth(),
            'due_date' => now()->addDays(10),
            'expected_amount_centimes' => 450000,
            'notes' => null,
        ];
    }

    public function forMonth(CarbonInterface|string $month): static
    {
        $start = Carbon::parse($month)->startOfMonth();

        return $this->state(fn (array $attributes): array => [
            'billing_month' => $start,
            'due_date' => $start->copy()->addDays(4),
        ]);
    }

    public function overdue(): static
    {
        return $this->state(fn (array $attributes): array => [
            'billing_month' => now()->subMonths(2)->startOfMonth(),
            'due_date' => now()->subMonths(2)->startOfMonth()->addDays(4),
        ]);
    }

    public function paid(): static
    {
        return $this->afterCreating(function (RentCharge $charge): void {
            $charge->payments()->create([
                'payment_date' => $charge->due_date,
                'amount_centimes' => $charge->expected_amount_centimes,
                'payment_method' => PaymentMethod::Cash,
                'status' => RentPaymentStatus::Valid,
            ]);
        });
    }

    public function partiallyPaid(): static
    {
        return $this->afterCreating(function (RentCharge $charge): void {
            $charge->payments()->create([
                'payment_date' => $charge->due_date,
                'amount_centimes' => intdiv($charge->expected_amount_centimes, 2),
                'payment_method' => PaymentMethod::Cash,
                'status' => RentPaymentStatus::Valid,
            ]);
        });
    }
}
