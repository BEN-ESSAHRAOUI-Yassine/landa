<?php

namespace Database\Factories;

use App\Enums\BillAllocationMethod;
use App\Models\Bill;
use App\Models\BillAllocation;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BillAllocation>
 */
class BillAllocationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'bill_id' => Bill::factory(),
            'tenant_id' => Tenant::factory(),
            'unit_id' => null,
            'method' => BillAllocationMethod::Custom,
            'percentage' => null,
            'amount' => 15000,
            'notes' => null,
        ];
    }
}
