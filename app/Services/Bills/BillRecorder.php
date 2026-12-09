<?php

namespace App\Services\Bills;

use App\Models\AuditLog;
use App\Models\Bill;
use Illuminate\Support\Facades\DB;

class BillRecorder
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Bill
    {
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
}
