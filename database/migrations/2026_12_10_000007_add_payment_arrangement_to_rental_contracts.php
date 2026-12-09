<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rental_contracts', function (Blueprint $table) {
            $table->decimal('agreed_payment', 14, 2)->nullable()->after('deposit_centimes');
            $table->json('payment_arrangement')->nullable()->after('agreed_payment');
        });
    }

    public function down(): void
    {
        Schema::table('rental_contracts', function (Blueprint $table) {
            $table->dropColumn(['agreed_payment', 'payment_arrangement']);
        });
    }
};
