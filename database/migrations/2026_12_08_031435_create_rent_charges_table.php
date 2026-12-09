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
        Schema::create('rent_charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_contract_id')->constrained()->restrictOnDelete();
            $table->date('billing_month')->index();
            $table->date('due_date')->index();
            $table->unsignedInteger('expected_amount_centimes');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['rental_contract_id', 'billing_month']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rent_charges');
    }
};
