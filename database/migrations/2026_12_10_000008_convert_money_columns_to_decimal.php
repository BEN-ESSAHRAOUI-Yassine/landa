<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->decimal('monthly_rent', 14, 2)->nullable()->after('description');
        });

        Schema::table('rental_contracts', function (Blueprint $table) {
            $table->decimal('monthly_rent', 14, 2)->nullable()->after('end_date');
            $table->decimal('deposit', 14, 2)->nullable()->after('monthly_rent');
        });

        DB::statement('update units set monthly_rent = monthly_rent_centimes / 100.0 where monthly_rent_centimes is not null');
        DB::statement('update rental_contracts set monthly_rent = monthly_rent_centimes / 100.0 where monthly_rent_centimes is not null');
        DB::statement('update rental_contracts set deposit = deposit_centimes / 100.0 where deposit_centimes is not null');

        Schema::table('units', function (Blueprint $table) {
            $table->dropColumn('monthly_rent_centimes');
        });

        Schema::table('rental_contracts', function (Blueprint $table) {
            $table->dropColumn(['monthly_rent_centimes', 'deposit_centimes']);
        });
    }

    public function down(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->unsignedInteger('monthly_rent_centimes')->nullable()->after('description');
        });

        Schema::table('rental_contracts', function (Blueprint $table) {
            $table->unsignedInteger('monthly_rent_centimes')->nullable()->after('end_date');
            $table->unsignedInteger('deposit_centimes')->nullable()->after('monthly_rent_centimes');
        });

        DB::statement('update units set monthly_rent_centimes = cast(monthly_rent * 100 as integer) where monthly_rent is not null');
        DB::statement('update rental_contracts set monthly_rent_centimes = cast(monthly_rent * 100 as integer) where monthly_rent is not null');
        DB::statement('update rental_contracts set deposit_centimes = cast(deposit * 100 as integer) where deposit is not null');

        Schema::table('units', function (Blueprint $table) {
            $table->dropColumn('monthly_rent');
        });

        Schema::table('rental_contracts', function (Blueprint $table) {
            $table->dropColumn(['monthly_rent', 'deposit']);
        });
    }
};
