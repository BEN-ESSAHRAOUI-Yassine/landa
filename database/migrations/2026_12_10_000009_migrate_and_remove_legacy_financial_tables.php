<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $categoryMap = $this->migrateCategories();
        $this->migrateExpenses($categoryMap);
        $billMap = $this->migrateUtilityBills();
        $this->migrateUtilityPayments($billMap);
        $this->migrateRentPayments();

        Schema::table('documents', function (Blueprint $table) {
            foreach (['expense_id', 'utility_bill_id', 'utility_payment_id', 'rent_charge_id', 'rent_payment_id'] as $column) {
                if (Schema::hasColumn('documents', $column)) {
                    $table->dropConstrainedForeignId($column);
                }
            }
        });

        foreach (['utility_payments', 'utility_bills', 'rent_payments', 'rent_charges', 'expenses', 'expense_categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }

    public function down(): void
    {
        // The legacy financial tables are intentionally not recreated.
    }

    /**
     * @return array<int, int>
     */
    private function migrateCategories(): array
    {
        if (! Schema::hasTable('expense_categories')) {
            return [];
        }

        $map = [];

        foreach (DB::table('expense_categories')->get() as $category) {
            $existing = DB::table('bill_categories')->where('name_key', $category->name_key)->first();

            if ($existing !== null) {
                $map[$category->id] = $existing->id;

                continue;
            }

            $map[$category->id] = DB::table('bill_categories')->insertGetId([
                'name' => $category->name,
                'name_key' => $category->name_key,
                'description' => $category->description,
                'icon' => $category->icon,
                'color' => $category->color,
                'archived_at' => $category->archived_at,
                'created_at' => $category->created_at,
                'updated_at' => $category->updated_at,
            ]);
        }

        return $map;
    }

    /**
     * @param  array<int, int>  $categoryMap
     */
    private function migrateExpenses(array $categoryMap): void
    {
        if (! Schema::hasTable('expenses')) {
            return;
        }

        foreach (DB::table('expenses')->get() as $expense) {
            DB::table('bills')->insert([
                'bill_category_id' => $categoryMap[$expense->expense_category_id] ?? null,
                'property_id' => $expense->property_id,
                'unit_id' => $expense->unit_id,
                'supplier' => null,
                'title' => $expense->description,
                'description' => $expense->notes,
                'amount' => $expense->amount_centimes !== null ? bcdiv((string) $expense->amount_centimes, '100', 2) : null,
                'issue_date' => $expense->expense_date,
                'paid_to_supplier' => (bool) $expense->is_paid,
                'supplier_payment_date' => $expense->payment_date,
                'supplier_payment_method' => $expense->payment_method,
                'supplier_reference' => $expense->payment_reference,
                'notes' => $expense->notes,
                'archived_at' => $expense->archived_at,
                'created_at' => $expense->created_at,
                'updated_at' => $expense->updated_at,
            ]);
        }
    }

    /**
     * @return array<int, int>
     */
    private function migrateUtilityBills(): array
    {
        if (! Schema::hasTable('utility_bills')) {
            return [];
        }

        $map = [];

        foreach (DB::table('utility_bills')->get() as $bill) {
            $amount = null;

            if ($bill->amount_centimes !== null) {
                $amount = bcadd(
                    bcdiv((string) $bill->amount_centimes, '100', 2),
                    bcdiv((string) ($bill->fees_centimes ?? 0), '100', 2),
                    2,
                );
            }

            $categoryId = DB::table('bill_categories')->where('name_key', $bill->utility_type)->value('id');

            if ($categoryId === null) {
                $categoryId = DB::table('bill_categories')->insertGetId([
                    'name' => ucfirst((string) $bill->utility_type),
                    'name_key' => $bill->utility_type,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $map[$bill->id] = DB::table('bills')->insertGetId([
                'bill_category_id' => $categoryId,
                'property_id' => $bill->property_id,
                'unit_id' => $bill->unit_id,
                'supplier' => null,
                'title' => $bill->invoice_number ?? ('Facture '.$bill->utility_type),
                'description' => null,
                'amount' => $amount,
                'period_start' => $bill->period_start,
                'period_end' => $bill->period_end,
                'issue_date' => $bill->issue_date,
                'due_date' => $bill->due_date,
                'consumption' => $bill->consumption,
                'utility_meter_id' => $bill->utility_meter_id,
                'paid_to_supplier' => false,
                'notes' => $bill->notes,
                'created_at' => $bill->created_at,
                'updated_at' => $bill->updated_at,
            ]);
        }

        return $map;
    }

    /**
     * @param  array<int, int>  $billMap
     */
    private function migrateUtilityPayments(array $billMap): void
    {
        if (! Schema::hasTable('utility_payments')) {
            return;
        }

        foreach (DB::table('utility_payments')->where('status', 'valid')->get() as $payment) {
            $billId = $billMap[$payment->utility_bill_id] ?? null;

            if ($billId === null) {
                continue;
            }

            DB::table('bills')->where('id', $billId)->update([
                'paid_to_supplier' => true,
                'supplier_payment_date' => $payment->payment_date,
                'supplier_payment_method' => $payment->payment_method,
                'supplier_reference' => $payment->reference,
            ]);
        }
    }

    private function migrateRentPayments(): void
    {
        if (! Schema::hasTable('rent_payments') || ! Schema::hasTable('rent_charges')) {
            return;
        }

        foreach (DB::table('rent_payments')->get() as $payment) {
            $charge = DB::table('rent_charges')->where('id', $payment->rent_charge_id)->first();

            if ($charge === null) {
                continue;
            }

            $contract = DB::table('rental_contracts')->where('id', $charge->rental_contract_id)->first();
            $amount = bcdiv((string) $payment->amount_centimes, '100', 2);

            $paymentId = DB::table('tenant_payments')->insertGetId([
                'tenant_id' => $contract->tenant_id ?? null,
                'rental_contract_id' => $charge->rental_contract_id,
                'unit_id' => $contract->unit_id ?? null,
                'amount' => $amount,
                'payment_date' => $payment->payment_date,
                'payment_method' => $payment->payment_method,
                'reference' => $payment->reference,
                'notes' => $payment->notes,
                'status' => $payment->status,
                'voided_at' => $payment->voided_at,
                'void_reason' => $payment->void_reason,
                'created_at' => $payment->created_at,
                'updated_at' => $payment->updated_at,
            ]);

            if ($contract !== null && $contract->tenant_id !== null) {
                DB::table('tenant_payment_components')->insert([
                    'tenant_payment_id' => $paymentId,
                    'label' => 'Loyer',
                    'kind' => 'rent',
                    'amount' => $amount,
                    'included_in_total' => true,
                    'sort_order' => 0,
                    'created_at' => $payment->created_at,
                    'updated_at' => $payment->updated_at,
                ]);
            }
        }
    }
};
