<?php

use App\Enums\UnitStatus;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\MeterReading;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\RentCharge;
use App\Models\RentPayment;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\UtilityBill;
use App\Models\UtilityMeter;
use App\Models\UtilityPayment;
use Database\Seeders\DemoDataSeeder;

test('the demo data seeder creates a coherent portfolio', function () {
    $this->seed(DemoDataSeeder::class);

    expect(Property::count())->toBe(3)
        ->and(Unit::count())->toBe(6)
        ->and(Tenant::count())->toBe(4)
        ->and(RentalContract::count())->toBe(5)
        ->and(Unit::query()->where('status', UnitStatus::Occupied)->count())->toBe(3)
        ->and(RentCharge::count())->toBe(9)
        ->and(RentPayment::count())->toBe(9)
        ->and(RentCharge::query()->paid()->count())->toBe(7)
        ->and(UtilityMeter::count())->toBe(5)
        ->and(MeterReading::count())->toBe(20)
        ->and(UtilityBill::count())->toBe(10)
        ->and(UtilityPayment::count())->toBe(7)
        ->and(UtilityBill::query()->unknownAmount()->count())->toBe(1)
        ->and(UtilityBill::query()->paid()->count())->toBe(6)
        ->and(ExpenseCategory::count())->toBe(13)
        ->and(Expense::count())->toBe(6)
        ->and(Expense::query()->unknownAmount()->count())->toBe(2)
        ->and(Expense::query()->paid()->count())->toBe(3);
});

test('the demo data seeder can be run twice without duplicating data', function () {
    $this->seed(DemoDataSeeder::class);
    $this->seed(DemoDataSeeder::class);

    expect(Property::count())->toBe(3)
        ->and(Unit::count())->toBe(6)
        ->and(Tenant::count())->toBe(4)
        ->and(RentalContract::count())->toBe(5)
        ->and(RentCharge::count())->toBe(9)
        ->and(RentPayment::count())->toBe(9)
        ->and(UtilityMeter::count())->toBe(5)
        ->and(MeterReading::count())->toBe(20)
        ->and(UtilityBill::count())->toBe(10)
        ->and(UtilityPayment::count())->toBe(7)
        ->and(ExpenseCategory::count())->toBe(13)
        ->and(Expense::count())->toBe(6);
});
