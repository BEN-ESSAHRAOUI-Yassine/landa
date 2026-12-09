<?php

namespace App\Services\Payments;

use App\Enums\PaymentComponentKind;
use App\Enums\TenantPaymentStatus;
use App\Models\BillAllocation;
use App\Models\Tenant;
use App\Models\TenantPayment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Records money actually received from a tenant, with an optional breakdown.
 *
 * The breakdown classifies the same money; it never adds to the payment total.
 */
class TenantPaymentRecorder
{
    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, array<string, mixed>>  $components
     */
    public function record(Tenant $tenant, array $attributes, array $components = []): TenantPayment
    {
        $amount = (int) $attributes['amount'];

        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => __('payments.invalid_amount')]);
        }

        $normalized = $this->normalizeComponents($components);

        if ($normalized !== [] && array_sum(array_column($normalized, 'amount')) !== $amount) {
            throw ValidationException::withMessages([
                'components' => __('payments.breakdown_mismatch'),
            ]);
        }

        return DB::transaction(function () use ($tenant, $attributes, $normalized, $amount): TenantPayment {
            $payment = TenantPayment::query()->create([
                'tenant_id' => $tenant->id,
                'rental_contract_id' => $attributes['rental_contract_id'] ?? null,
                'unit_id' => $attributes['unit_id'] ?? null,
                'amount' => $amount,
                'payment_date' => $attributes['payment_date'],
                'payment_method' => $attributes['payment_method'],
                'reference' => $attributes['reference'] ?? null,
                'notes' => $attributes['notes'] ?? null,
                'status' => TenantPaymentStatus::Valid,
            ]);

            $this->replaceComponents($payment, $normalized);

            return $payment;
        });
    }

    /**
     * Replace the breakdown of a payment without changing the received amount.
     *
     * @param  array<int, array<string, mixed>>  $components
     */
    public function updateBreakdown(TenantPayment $payment, array $components): TenantPayment
    {
        $normalized = $this->normalizeComponents($components);

        if ($normalized !== [] && array_sum(array_column($normalized, 'amount')) !== $payment->amount) {
            throw ValidationException::withMessages([
                'components' => __('payments.breakdown_mismatch'),
            ]);
        }

        return DB::transaction(function () use ($payment, $normalized): TenantPayment {
            $payment->components()->delete();
            $this->replaceComponents($payment, $normalized);

            return $payment->refresh();
        });
    }

    public function void(TenantPayment $payment, string $reason): void
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['void_reason' => __('payments.void_reason_required')]);
        }

        $payment->void(Carbon::now(), $reason);
    }

    /**
     * @param  array<int, array<string, mixed>>  $components
     * @return array<int, array<string, mixed>>
     */
    private function normalizeComponents(array $components): array
    {
        $normalized = [];

        foreach (array_values($components) as $index => $component) {
            $amount = (int) ($component['amount'] ?? 0);

            if ($amount <= 0) {
                continue;
            }

            $kind = $component['kind'] instanceof PaymentComponentKind
                ? $component['kind']
                : PaymentComponentKind::tryFrom((string) ($component['kind'] ?? 'other')) ?? PaymentComponentKind::Other;

            $normalized[] = [
                'label' => (string) ($component['label'] ?? $kind->label()),
                'kind' => $kind,
                'amount' => $amount,
                'included_in_total' => (bool) ($component['included_in_total'] ?? true),
                'bill_allocation_id' => isset($component['bill_allocation_id']) && $component['bill_allocation_id'] !== ''
                    ? (int) $component['bill_allocation_id']
                    : null,
                'sort_order' => $index,
            ];
        }

        return $normalized;
    }

    /**
     * @param  array<int, array<string, mixed>>  $components
     */
    private function replaceComponents(TenantPayment $payment, array $components): void
    {
        foreach ($components as $component) {
            if ($component['bill_allocation_id'] !== null) {
                $allocation = BillAllocation::query()->whereKey($component['bill_allocation_id'])->first();

                if ($allocation === null || $allocation->tenant_id !== $payment->tenant_id) {
                    throw ValidationException::withMessages([
                        'components' => __('payments.invalid_allocation'),
                    ]);
                }

                $remaining = $allocation->amount - $allocation->paidAmount();

                if ($component['amount'] > $remaining) {
                    throw ValidationException::withMessages([
                        'components' => __('payments.allocation_overpaid'),
                    ]);
                }
            }

            $payment->components()->create($component);
        }
    }
}
