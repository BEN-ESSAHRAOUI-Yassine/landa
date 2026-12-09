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
        Schema::create('utility_bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('utility_meter_id')->nullable()->constrained()->nullOnDelete();
            $table->string('utility_type')->index();
            $table->string('invoice_number')->nullable();
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->date('issue_date')->nullable();
            $table->date('due_date')->nullable()->index();
            $table->decimal('consumption', 14, 3)->nullable();
            $table->unsignedInteger('amount_centimes')->nullable();
            $table->unsignedInteger('fees_centimes')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['utility_type', 'due_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('utility_bills');
    }
};
