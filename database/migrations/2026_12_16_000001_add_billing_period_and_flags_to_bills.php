<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->string('billing_period', 7)->nullable()->after('due_date');
            $table->boolean('paid_before_ownership')->default(false)->after('paid_to_supplier');
            $table->boolean('excluded_from_reports')->default(false)->after('paid_before_ownership');
        });

        $this->backfillBillingPeriod();

        Schema::table('bills', function (Blueprint $table) {
            $table->string('billing_period', 7)->nullable(false)->change();
            $table->index('billing_period');
        });

        Schema::table('bills', function (Blueprint $table) {
            $table->dropForeign(['meter_reading_id']);
        });

        Schema::table('bills', function (Blueprint $table) {
            $table->dropColumn(['period_start', 'period_end', 'consumption', 'unit_of_measure', 'meter_reading_id']);
        });
    }

    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->date('period_start')->nullable()->after('amount');
            $table->date('period_end')->nullable()->after('period_start');
            $table->decimal('consumption', 14, 3)->nullable()->after('due_date');
            $table->string('unit_of_measure', 20)->nullable()->after('consumption');
            $table->foreignId('meter_reading_id')->nullable()->after('unit_of_measure')->constrained()->nullOnDelete();
        });

        foreach (DB::table('bills')->get() as $bill) {
            $period = CarbonImmutable::createFromFormat('Y-m', (string) $bill->billing_period);

            if (! $period instanceof CarbonImmutable) {
                continue;
            }

            DB::table('bills')->where('id', $bill->id)->update([
                'period_start' => $period->startOfMonth()->toDateString(),
                'period_end' => $period->endOfMonth()->toDateString(),
            ]);
        }

        Schema::table('bills', function (Blueprint $table) {
            $table->dropIndex(['billing_period']);
            $table->dropColumn(['billing_period', 'paid_before_ownership', 'excluded_from_reports']);
        });
    }

    private function backfillBillingPeriod(): void
    {
        DB::table('bills')->orderBy('id')->chunk(200, function ($bills): void {
            foreach ($bills as $bill) {
                $reference = $bill->period_start ?? $bill->issue_date ?? $bill->created_at ?? null;

                $period = $reference !== null
                    ? CarbonImmutable::parse((string) $reference)->format('Y-m')
                    : CarbonImmutable::now()->format('Y-m');

                DB::table('bills')->where('id', $bill->id)->update(['billing_period' => $period]);
            }
        });
    }
};
