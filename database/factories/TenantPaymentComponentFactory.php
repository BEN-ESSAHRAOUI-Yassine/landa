<?php

namespace Database\Factories;

use App\Enums\PaymentComponentKind;
use App\Models\TenantPayment;
use App\Models\TenantPaymentComponent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenantPaymentComponent>
 */
class TenantPaymentComponentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_payment_id' => TenantPayment::factory(),
            'label' => 'Loyer',
            'kind' => PaymentComponentKind::Rent,
            'amount' => 100000,
            'included_in_total' => true,
            'bill_allocation_id' => null,
            'sort_order' => 0,
        ];
    }
}
