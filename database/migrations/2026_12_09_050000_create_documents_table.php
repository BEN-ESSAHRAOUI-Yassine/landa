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
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('category')->index();
            $table->string('original_filename');
            $table->string('stored_filename')->unique();
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->string('disk')->default('local');
            $table->string('path')->unique();
            $table->text('description')->nullable();

            $table->foreignId('property_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('tenant_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('rental_contract_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('rent_charge_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('rent_payment_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('utility_bill_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('utility_payment_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('expense_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('meter_reading_id')->nullable()->constrained()->restrictOnDelete();

            $table->timestamp('uploaded_at')->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
