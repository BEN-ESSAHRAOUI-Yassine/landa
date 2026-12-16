<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('documents', 'meter_reading_id')) {
            Schema::table('documents', function (Blueprint $table) {
                $table->dropForeign(['meter_reading_id']);
            });

            Schema::table('documents', function (Blueprint $table) {
                $table->dropColumn('meter_reading_id');
            });
        }

        Schema::dropIfExists('meter_readings');
    }

    public function down(): void
    {
        Schema::create('meter_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('utility_meter_id')->constrained()->cascadeOnDelete();
            $table->date('reading_date');
            $table->decimal('reading_value', 14, 3);
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['utility_meter_id', 'reading_date']);
        });

        Schema::table('documents', function (Blueprint $table) {
            $table->foreignId('meter_reading_id')->nullable()->constrained()->restrictOnDelete();
        });
    }
};
