<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->foreignId('tenant_payment_id')->nullable()->after('expense_id')->constrained()->nullOnDelete();
            $table->foreignId('bill_id')->nullable()->after('tenant_payment_id')->constrained()->nullOnDelete();
            $table->foreignId('bill_allocation_id')->nullable()->after('bill_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('bill_allocation_id');
            $table->dropConstrainedForeignId('bill_id');
            $table->dropConstrainedForeignId('tenant_payment_id');
        });
    }
};
