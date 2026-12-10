<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('utility_meter_unit', function (Blueprint $table) {
            $table->id();
            $table->foreignId('utility_meter_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->unique(['utility_meter_id', 'unit_id']);
        });

        if (! Schema::hasColumn('utility_meters', 'unit_id')) {
            return;
        }

        foreach (DB::table('utility_meters')->whereNotNull('unit_id')->orderBy('id')->get() as $meter) {
            DB::table('utility_meter_unit')->insertOrIgnore([
                'utility_meter_id' => $meter->id,
                'unit_id' => $meter->unit_id,
            ]);
        }

        Schema::table('utility_meters', function (Blueprint $table) {
            $table->dropForeign(['unit_id']);
        });

        Schema::table('utility_meters', function (Blueprint $table) {
            $table->dropColumn('unit_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('utility_meter_unit');
    }
};
