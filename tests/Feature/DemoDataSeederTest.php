<?php

use App\Enums\UnitStatus;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\Tenant;
use App\Models\Unit;
use Database\Seeders\DemoDataSeeder;

test('the demo data seeder creates a coherent portfolio', function () {
    $this->seed(DemoDataSeeder::class);

    expect(Property::count())->toBe(3)
        ->and(Unit::count())->toBe(6)
        ->and(Tenant::count())->toBe(4)
        ->and(RentalContract::count())->toBe(5)
        ->and(Unit::query()->where('status', UnitStatus::Occupied)->count())->toBe(3);
});

test('the demo data seeder can be run twice without duplicating data', function () {
    $this->seed(DemoDataSeeder::class);
    $this->seed(DemoDataSeeder::class);

    expect(Property::count())->toBe(3)
        ->and(Unit::count())->toBe(6)
        ->and(Tenant::count())->toBe(4)
        ->and(RentalContract::count())->toBe(5);
});
