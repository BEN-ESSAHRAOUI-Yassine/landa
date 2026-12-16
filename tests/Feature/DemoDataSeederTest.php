<?php

use App\Models\Bill;
use App\Models\BillAllocation;
use App\Models\BillCategory;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\Tenant;
use App\Models\TenantPayment;
use App\Models\TenantPaymentComponent;
use App\Models\Unit;
use App\Models\UtilityMeter;
use Database\Seeders\DemoDataSeeder;

test('the demo data seeder creates a coherent portfolio', function () {
    $this->seed(DemoDataSeeder::class);

    expect(Property::count())->toBe(3)
        ->and(Unit::count())->toBe(6)
        ->and(Tenant::count())->toBe(4)
        ->and(RentalContract::count())->toBe(5)
        ->and(TenantPayment::count())->toBe(4)
        ->and(TenantPaymentComponent::count())->toBe(5)
        ->and(BillCategory::count())->toBe(8)
        ->and(Bill::count())->toBe(6)
        ->and(Bill::query()->whereNotNull('billing_period')->count())->toBe(6)
        ->and(BillCategory::query()->whereNotNull('utility_type')->count())->toBe(2)
        ->and(BillAllocation::count())->toBe(1)
        ->and(Bill::query()->unknownAmount()->count())->toBe(1)
        ->and(UtilityMeter::count())->toBe(5);
});

test('the demo data seeder can be run twice without duplicating data', function () {
    $this->seed(DemoDataSeeder::class);
    $this->seed(DemoDataSeeder::class);

    expect(Property::count())->toBe(3)
        ->and(Unit::count())->toBe(6)
        ->and(Tenant::count())->toBe(4)
        ->and(RentalContract::count())->toBe(5)
        ->and(TenantPayment::count())->toBe(4)
        ->and(TenantPaymentComponent::count())->toBe(5)
        ->and(BillCategory::count())->toBe(8)
        ->and(Bill::count())->toBe(6)
        ->and(BillAllocation::count())->toBe(1)
        ->and(UtilityMeter::count())->toBe(5);
});
