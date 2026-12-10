<?php

use App\Enums\UtilityMeterStatus;
use App\Enums\UtilityType;
use App\Livewire\Utilities\Meters\Form;
use App\Livewire\Utilities\Meters\Index;
use App\Livewire\Utilities\Meters\Show;
use App\Models\AuditLog;
use App\Models\MeterReading;
use App\Models\Property;
use App\Models\Unit;
use App\Models\User;
use App\Models\UtilityMeter;
use App\Services\MeterConsumption;
use App\Services\MeterReadingRecorder;
use Illuminate\Validation\ValidationException;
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

function recordReading(UtilityMeter $meter, string $date, float|string $value): MeterReading
{
    return app(MeterReadingRecorder::class)->record($meter, [
        'reading_date' => $date,
        'reading_value' => $value,
    ]);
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

test('the first reading has no invented consumption', function () {
    $meter = electricityMeter();

    $reading = recordReading($meter, '2026-01-01', '1000');

    expect($reading->consumption())->toBeNull()
        ->and(app(MeterConsumption::class)->total($meter))->toBe(0.0);
});

test('consumption is derived from the immediately previous reading', function () {
    $meter = electricityMeter();

    recordReading($meter, '2026-01-01', '1000');
    recordReading($meter, '2026-02-01', '1150,5');
    $third = recordReading($meter, '2026-03-01', '1300');

    expect($third->consumption())->toBe(149.5)
        ->and(app(MeterConsumption::class)->total($meter))->toBe(300.0);
});

test('readings must be chronological and cannot have the same date', function () {
    $meter = electricityMeter();

    recordReading($meter, '2026-02-01', '1000');

    expect(fn () => recordReading($meter, '2026-02-01', '1100'))
        ->toThrow(ValidationException::class);

    expect(fn () => recordReading($meter, '2026-01-01', '900'))
        ->toThrow(ValidationException::class);

    expect(MeterReading::count())->toBe(1);
});

test('a reading cannot be lower than the previous valid reading', function () {
    $meter = electricityMeter();

    recordReading($meter, '2026-01-01', '1000');

    expect(fn () => recordReading($meter, '2026-02-01', '900'))
        ->toThrow(ValidationException::class);

    expect(MeterReading::count())->toBe(1);
});

test('invalid reading values are rejected', function () {
    $meter = electricityMeter();

    foreach (['abc', '-10'] as $value) {
        expect(fn () => app(MeterReadingRecorder::class)->record($meter, [
            'reading_date' => '2026-01-01',
            'reading_value' => $value,
        ]))->toThrow(ValidationException::class);
    }

    expect(MeterReading::count())->toBe(0);
});

test('the meter screen records a reading and shows its consumption', function () {
    $meter = electricityMeter();
    recordReading($meter, '2026-01-01', '1000');

    Livewire::test(Show::class, ['meter' => $meter])
        ->set('reading_date', '2026-02-01')
        ->set('reading_value', '1250')
        ->call('recordReading')
        ->assertHasNoErrors();

    expect($meter->readings()->count())->toBe(2)
        ->and($meter->latestReading()->reading_value)->toBe(1250.0);
});

test('correcting a reading keeps an audit trail and validates neighbours', function () {
    $meter = electricityMeter();

    recordReading($meter, '2026-01-01', '1000');
    $second = recordReading($meter, '2026-02-01', '1200');
    recordReading($meter, '2026-03-01', '1400');

    Livewire::test(Show::class, ['meter' => $meter])
        ->call('startCorrecting', $second->id)
        ->set('correction_value', '1100')
        ->call('correctReading')
        ->assertHasNoErrors();

    expect($second->fresh()->reading_value)->toBe(1100.0)
        ->and($second->fresh()->consumption())->toBe(100.0);

    $log = AuditLog::query()->where('action', 'meter_reading.corrected')->firstOrFail();

    expect((float) $log->metadata['old_value'])->toBe(1200.0)
        ->and((float) $log->metadata['new_value'])->toBe(1100.0);

    Livewire::test(Show::class, ['meter' => $meter])
        ->call('startCorrecting', $second->id)
        ->set('correction_value', '1500')
        ->call('correctReading')
        ->assertHasErrors('correction_value');
});

test('the monthly consumption series contains one point per month', function () {
    $meter = electricityMeter();

    recordReading($meter, now()->subMonth()->startOfMonth()->toDateString(), '1000');
    recordReading($meter, now()->startOfMonth()->toDateString(), '1120');

    $series = app(MeterConsumption::class)->monthly($meter);

    expect($series)->toHaveCount(12)
        ->and($series[10]['consumption'])->toBe(0.0)
        ->and($series[11]['consumption'])->toBe(120.0);
});
