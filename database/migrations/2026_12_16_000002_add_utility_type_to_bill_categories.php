<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bill_categories', function (Blueprint $table) {
            $table->string('utility_type', 20)->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('bill_categories', function (Blueprint $table) {
            $table->dropColumn('utility_type');
        });
    }
};
