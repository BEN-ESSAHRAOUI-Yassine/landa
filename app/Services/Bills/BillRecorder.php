<?php

namespace App\Services\Bills;

use App\Models\AuditLog;
use App\Models\Bill;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class BillRecorder
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Bill
    {
        $attributes['billing_period'] = $this->resolveBillingPeriod($attributes);

        return DB::transaction(function () use ($attributes): Bill {
            $bill = Bill::query()->create($attributes);

            AuditLog::record('bill.created', $bill, null, [
                'title' => $bill->title,
                'amount' => $bill->amount,
            ]);

            return $bill;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Bill $bill, array $attributes): Bill
    {
        if (array_key_exists('billing_period', $attributes)) {
            $attributes['billing_period'] = $this->resolveBillingPeriod([
                ...$attributes,
                'billing_period' => $attributes['billing_period'] ?? $bill->billing_period,
                'issue_date' => $attributes['issue_date'] ?? $bill->issue_date,
            ]);
        }

        return DB::transaction(function () use ($bill, $attributes): Bill {
            $bill->update($attributes);

            AuditLog::record('bill.updated', $bill, null, [
                'title' => $bill->title,
                'amount' => $bill->amount,
            ]);

            return $bill->refresh();
        });
    }

    public function archive(Bill $bill): void
    {
        $bill->archive();

        AuditLog::record('bill.archived', $bill, null, ['title' => $bill->title]);
    }

    public function restore(Bill $bill): void
    {
        $bill->restore();

        AuditLog::record('bill.restored', $bill, null, ['title' => $bill->title]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function resolveBillingPeriod(array $attributes): string
    {
        $normalized = Bill::normalizeBillingPeriod(
            is_string($attributes['billing_period'] ?? null) ? $attributes['billing_period'] : null,
        );

        if ($normalized !== null) {
            return $normalized;
        }

        $reference = $attributes['issue_date'] ?? $attributes['due_date'] ?? null;

        return $reference !== null
            ? CarbonImmutable::parse((string) $reference)->format('Y-m')
            : CarbonImmutable::now()->format('Y-m');
    }
}
