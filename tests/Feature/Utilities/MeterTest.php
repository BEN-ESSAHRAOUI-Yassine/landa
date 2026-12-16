<?php

use App\Enums\UtilityMeterStatus;
use App\Enums\UtilityType;
use App\Livewire\Utilities\Meters\Form;
use App\Livewire\Utilities\Meters\Index;
use App\Livewire\Utilities\Meters\Show;
use App\Models\Bill;
use App\Models\BillCategory;
use App\Models\Property;
use App\Models\Unit;
use App\Models\User;
use App\Models\UtilityMeter;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

function electricityMeter(array $attributes = []): UtilityMeter
{
    return UtilityMeter::factory()->create(array_merge([
        'utility_type' => UtilityType::Electricity,
        'status' => UtilityMeterStatus::Active,
    ], $attributes));
}

test('an owner can create an electricity meter from the meter screen', function () {
    $property = Property::factory()->create();

    Livewire::test(Form::class)
        ->set('identifier', 'ELEC-001')
        ->set('propertyId', (string) $property->id)
        ->set('status', UtilityMeterStatus::Active->value)
        ->call('save')
        ->assertHasNoErrors();

    $meter = UtilityMeter::firstOrFail();

    expect($meter->identifier)->toBe('ELEC-001')
        ->and($meter->utility_type)->toBe(UtilityType::Electricity)
        ->and($meter->property_id)->toBe($property->id)
        ->and($meter->units)->toHaveCount(0)
        ->and($meter->status)->toBe(UtilityMeterStatus::Active);
});

test('a meter can be attached to a unit and inherits its property', function () {
    $property = Property::factory()->create();
    $unit = Unit::factory()->for($property)->create();

    Livewire::test(Form::class)
        ->set('identifier', 'WATER-UNIT-01')
        ->set('unitIds', [(string) $unit->id])
        ->call('save')
        ->assertHasNoErrors();

    $meter = UtilityMeter::firstOrFail();

    expect($meter->units->pluck('id')->all())->toBe([$unit->id])
        ->and($meter->property_id)->toBe($property->id);
});

test('a meter can be shared between several units of the same property', function () {
    $property = Property::factory()->create();
    $units = Unit::factory()->count(3)->for($property)->create();

    Livewire::test(Form::class)
        ->set('identifier', 'ELEC-SHARED-01')
        ->set('unitIds', $units->pluck('id')->map(fn (int $id): string => (string) $id)->all())
        ->call('save')
        ->assertHasNoErrors();

    $meter = UtilityMeter::firstOrFail();

    expect($meter->units()->orderBy('name')->pluck('units.id')->sort()->values()->all())
        ->toBe($units->pluck('id')->sort()->values()->all())
        ->and($meter->property_id)->toBe($property->id);
});

test('units of different properties cannot share a meter', function () {
    $first = Unit::factory()->create();
    $second = Unit::factory()->create();

    Livewire::test(Form::class)
        ->set('identifier', 'ELEC-CROSS-01')
        ->set('unitIds', [(string) $first->id, (string) $second->id])
        ->call('save')
        ->assertHasErrors('unitIds');

    expect(UtilityMeter::count())->toBe(0);
});

test('a meter requires a property or a unit', function () {
    Livewire::test(Form::class)
        ->set('identifier', 'NO-LOCATION')
        ->call('save')
        ->assertHasErrors('propertyId');

    expect(UtilityMeter::count())->toBe(0);
});

test('the water screen only lists water meters and the electricity screen only electricity meters', function () {
    $electricity = electricityMeter();
    $water = UtilityMeter::factory()->water()->create();

    Livewire::test(Index::class, ['type' => 'electricity'])
        ->assertViewHas('meters', fn ($meters): bool => $meters->total() === 1
            && $meters->first()->id === $electricity->id);

    Livewire::test(Index::class, ['type' => 'water'])
        ->assertViewHas('meters', fn ($meters): bool => $meters->total() === 1
            && $meters->first()->id === $water->id);
});

test('the meter list shows counted bills and ignores excluded bills', function () {
    $meter = electricityMeter();
    $category = BillCategory::factory()->create(['utility_type' => UtilityType::Electricity]);

    Bill::factory()->forProperty($meter->property)->create([
        'bill_category_id' => $category->id,
        'utility_meter_id' => $meter->id,
        'amount' => 40000,
    ]);

    Bill::factory()->forProperty($meter->property)->excludedFromReports()->create([
        'bill_category_id' => $category->id,
        'utility_meter_id' => $meter->id,
        'amount' => 90000,
    ]);

    Livewire::test(Index::class, ['type' => 'electricity'])
        ->assertViewHas('meters', function ($meters): bool {
            $row = $meters->first();

            return (int) $row->bills_count === 1 && (int) $row->counted_bills_total === 40000;
        });
});

test('the meter screen groups counted bills by billing period and totals them', function () {
    $meter = electricityMeter();
    $category = BillCategory::factory()->create(['utility_type' => UtilityType::Electricity]);

    foreach ([['2026-01', 30000], ['2026-02', 50000], ['2026-02', 20000]] as [$period, $amount]) {
        Bill::factory()->forProperty($meter->property)->create([
            'bill_category_id' => $category->id,
            'utility_meter_id' => $meter->id,
            'billing_period' => $period,
            'amount' => $amount,
            'paid_to_supplier' => $period === '2026-01',
        ]);
    }

    Livewire::test(Show::class, ['meter' => $meter])
        ->assertViewHas('totalBilled', 100000)
        ->assertViewHas('paidToSupplier', 30000)
        ->assertViewHas('series', fn (array $series): bool => count($series) === 2
            && $series[0]['label'] === '01-2026'
            && $series[0]['amount'] === 30000
            && $series[1]['amount'] === 70000);
});

test('the meter screen hides bills excluded from calculations', function () {
    $meter = electricityMeter();
    $category = BillCategory::factory()->create(['utility_type' => UtilityType::Electricity]);

    Bill::factory()->forProperty($meter->property)->paidBeforeOwnership()->create([
        'bill_category_id' => $category->id,
        'utility_meter_id' => $meter->id,
        'amount' => 70000,
    ]);

    Livewire::test(Show::class, ['meter' => $meter])
        ->assertViewHas('bills', fn ($bills): bool => $bills->isEmpty())
        ->assertViewHas('totalBilled', 0);
});
