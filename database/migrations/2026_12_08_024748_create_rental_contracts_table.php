<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('rental_contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->unsignedInteger('monthly_rent_centimes');
            $table->unsignedInteger('deposit_centimes')->nullable();
            $table->unsignedTinyInteger('due_day')->default(5);
            $table->string('payment_frequency')->default('monthly');
            $table->string('status')->default('draft')->index();
            $table->boolean('overlap_confirmed')->default(false);
            $table->text('notes')->nullable();
            $table->date('terminated_at')->nullable();
            $table->string('termination_reason')->nullable();
            $table->timestamps();

            $table->index(['unit_id', 'status']);
            $table->index(['tenant_id', 'status']);
            $table->index(['start_date', 'end_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rental_contracts');
    }
};
