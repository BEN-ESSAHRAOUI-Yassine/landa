<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\UtilityPaymentStatus;
use App\Enums\UtilityType;
use App\Models\Property;
use App\Models\UtilityBill;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<UtilityBill>
 */
class UtilityBillFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $periodStart = now()->subMonth()->startOfMonth();

        return [
            'property_id' => Property::factory(),
            'unit_id' => null,
            'utility_meter_id' => null,
            'utility_type' => UtilityType::Electricity,
            'invoice_number' => strtoupper(fake()->bothify('INV-####-??')),
            'period_start' => $periodStart->toDateString(),
            'period_end' => $periodStart->copy()->endOfMonth()->toDateString(),
            'issue_date' => $periodStart->copy()->endOfMonth()->toDateString(),
            'due_date' => now()->addDays(10)->toDateString(),
            'consumption' => null,
            'amount_centimes' => 45000,
            'fees_centimes' => null,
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

    public function unknownAmount(): static
    {
        return $this->state(fn (array $attributes): array => [
            'amount_centimes' => null,
        ]);
    }

    public function overdue(): static
    {
        return $this->state(fn (array $attributes): array => [
            'due_date' => now()->subDays(10)->toDateString(),
        ]);
    }

    public function paid(): static
    {
        return $this->afterCreating(function (UtilityBill $bill): void {
            $bill->payments()->create([
                'payment_date' => $bill->due_date ?? Carbon::today(),
                'amount_centimes' => $bill->amount_centimes,
                'payment_method' => PaymentMethod::Cash,
                'status' => UtilityPaymentStatus::Valid,
            ]);
        });
    }

    public function partiallyPaid(): static
    {
        return $this->afterCreating(function (UtilityBill $bill): void {
            $bill->payments()->create([
                'payment_date' => $bill->due_date ?? Carbon::today(),
                'amount_centimes' => intdiv((int) $bill->amount_centimes, 2),
                'payment_method' => PaymentMethod::Cash,
                'status' => UtilityPaymentStatus::Valid,
            ]);
        });
    }
}
