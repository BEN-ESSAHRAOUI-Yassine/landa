<?php

use App\Enums\ContractStatus;
use App\Livewire\Properties\Show;
use App\Livewire\Units\Form;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('an owner can add a unit to a property', function () {
    $property = Property::factory()->create();

    Livewire::test(Form::class, ['property' => $property])
        ->set('name', 'Appartement 1')
        ->set('floor', '1')
        ->set('monthly_rent', '3 500,50')
        ->call('save')
        ->assertHasNoErrors();

    $unit = $property->units()->firstOrFail();

    expect($unit->name)->toBe('Appartement 1')
        ->and($unit->floor)->toBe('1')
        ->and($unit->monthly_rent_centimes)->toBe(350050);
});

test('a unit rent is optional', function () {
    $property = Property::factory()->create();

    Livewire::test(Form::class, ['property' => $property])
        ->set('name', 'Local')
        ->set('monthly_rent', '')
        ->call('save')
        ->assertHasNoErrors();

    expect($property->units()->firstOrFail()->monthly_rent_centimes)->toBeNull();
});

test('an invalid unit rent is rejected', function () {
    $property = Property::factory()->create();

    Livewire::test(Form::class, ['property' => $property])
        ->set('name', 'Appartement')
        ->set('monthly_rent', 'abc')
        ->call('save')
        ->assertHasErrors('monthly_rent');

    expect($property->units()->count())->toBe(0);
});

test('a negative unit rent is rejected', function () {
    $property = Property::factory()->create();

    Livewire::test(Form::class, ['property' => $property])
        ->set('name', 'Appartement')
        ->set('monthly_rent', '-100')
        ->call('save')
        ->assertHasErrors('monthly_rent');
});

test('unit names are unique inside a property', function () {
    $property = Property::factory()->create();
    Unit::factory()->for($property)->create(['name' => 'Appartement 1']);

    Livewire::test(Form::class, ['property' => $property])
        ->set('name', 'Appartement 1')
        ->call('save')
        ->assertHasErrors('name');

    expect($property->units()->count())->toBe(1);
});

test('the same unit name can be used in another property', function () {
    $first = Property::factory()->create();
    $second = Property::factory()->create();
    Unit::factory()->for($first)->create(['name' => 'Appartement 1']);

    Livewire::test(Form::class, ['property' => $second])
        ->set('name', 'Appartement 1')
        ->call('save')
        ->assertHasNoErrors();

    expect($second->units()->count())->toBe(1);
});

test('a unit can be edited', function () {
    $unit = Unit::factory()->create(['name' => 'Appartement 1', 'monthly_rent_centimes' => 300000]);

    Livewire::test(Form::class, ['unit' => $unit])
        ->assertSet('name', 'Appartement 1')
        ->set('name', 'Appartement rénové')
        ->set('monthly_rent', '4 200,00')
        ->call('save')
        ->assertHasNoErrors();

    $unit->refresh();

    expect($unit->name)->toBe('Appartement rénové')
        ->and($unit->monthly_rent_centimes)->toBe(420000);
});

test('a unit without an active contract can be archived and restored', function () {
    $property = Property::factory()->create();
    $unit = Unit::factory()->for($property)->create();

    Livewire::test(Show::class, ['property' => $property])
        ->call('archiveUnit', $unit->id);

    expect($unit->fresh()->status->value)->toBe('inactive');

    Livewire::test(Show::class, ['property' => $property])
        ->call('restoreUnit', $unit->id);

    expect($unit->fresh()->status->value)->toBe('vacant');
});

test('a unit with an active contract cannot be archived', function () {
    $property = Property::factory()->create();
    $unit = Unit::factory()->for($property)->create();

    RentalContract::factory()
        ->for($unit)
        ->for(Tenant::factory())
        ->create(['status' => ContractStatus::Active]);

    Livewire::test(Show::class, ['property' => $property])
        ->call('archiveUnit', $unit->id);

    expect($unit->fresh()->status->value)->not->toBe('inactive');
});
