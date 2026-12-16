<?php

namespace App\Services\Bills;

use App\Enums\BillAllocationMethod;
use App\Models\AuditLog;
use App\Models\Bill;
use App\Models\BillAllocation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates and edits explicit tenant charges derived from a bill.
 */
class BillAllocator
{
    /**
     * @param  array<int, array<string, mixed>>  $allocations
     * @return array<int, BillAllocation>
     */
    public function allocate(Bill $bill, array $allocations): array
    {
        if (! $bill->canBeAllocated()) {
            throw ValidationException::withMessages([
                'allocations' => __('bills.allocation_blocked'),
            ]);
        }

        $created = [];

        DB::transaction(function () use ($bill, $allocations, &$created): void {
            $total = 0;

            foreach ($allocations as $allocation) {
                $amount = (int) ($allocation['amount'] ?? 0);

                if ($amount <= 0) {
                    continue;
                }

                $method = $allocation['method'] instanceof BillAllocationMethod
                    ? $allocation['method']
                    : BillAllocationMethod::tryFrom((string) ($allocation['method'] ?? 'custom')) ?? BillAllocationMethod::Custom;

                if ($method->requiresKnownAmount() && $bill->amount === null) {
                    throw ValidationException::withMessages([
                        'allocations' => __('bills.allocation_requires_amount'),
                    ]);
                }

                $total += $amount;

                $created[] = BillAllocation::query()->create([
                    'bill_id' => $bill->id,
                    'tenant_id' => (int) $allocation['tenant_id'],
                    'unit_id' => isset($allocation['unit_id']) ? (int) $allocation['unit_id'] : null,
                    'method' => $method,
                    'percentage' => $allocation['percentage'] ?? null,
                    'amount' => $amount,
                    'notes' => $allocation['notes'] ?? null,
                ]);
            }

            if ($bill->amount !== null && $total > $bill->amount) {
                throw ValidationException::withMessages([
                    'allocations' => __('bills.allocation_exceeds_bill'),
                ]);
            }

            AuditLog::record('bill_allocation.created', $bill, null, [
                'count' => count($created),
                'allocated' => $total,
            ]);
        });

        return $created;
    }

    /**
     * @param  array<int, int>  $tenantIds
     * @return array<int, BillAllocation>
     */
    public function allocateEqual(Bill $bill, array $tenantIds): array
    {
        $tenantIds = array_values(array_unique(array_map('intval', $tenantIds)));

        if ($tenantIds === [] || $bill->amount === null) {
            throw ValidationException::withMessages([
                'allocations' => __('bills.allocation_requires_amount'),
            ]);
        }

        $share = intdiv($bill->amount, count($tenantIds));
        $remainder = $bill->amount - ($share * count($tenantIds));

        $allocations = [];

        foreach ($tenantIds as $index => $tenantId) {
            $allocations[] = [
                'tenant_id' => $tenantId,
                'method' => BillAllocationMethod::Equal,
                'amount' => $share + ($index === 0 ? $remainder : 0),
            ];
        }

        return $this->allocate($bill, $allocations);
    }

    public function delete(BillAllocation $allocation, bool $confirmed = false): void
    {
        $hasPayments = $allocation->components()->exists();

        if ($hasPayments && ! $confirmed) {
            throw ValidationException::withMessages([
                'allocations' => __('bills.allocation_has_payments'),
            ]);
        }

        AuditLog::record('bill_allocation.deleted', $allocation->bill, null, [
            'tenant_id' => $allocation->tenant_id,
            'amount' => $allocation->amount,
        ]);

        $allocation->delete();
    }
}
