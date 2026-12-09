<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_payment_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_payment_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->string('kind', 30)->default('other');
            $table->decimal('amount', 14, 2);
            $table->boolean('included_in_total')->default(true);
            $table->foreignId('bill_allocation_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['kind', 'included_in_total']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_payment_components');
    }
};
