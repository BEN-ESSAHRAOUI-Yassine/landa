<?php

use App\Enums\ContractStatus;
use App\Enums\PropertyType;
use App\Livewire\Properties\Form;
use App\Livewire\Properties\Index;
use App\Livewire\Properties\Show;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('an owner can create a property', function () {
    Livewire::test(Form::class)
        ->set('name', 'Résidence Al Amal')
        ->set('type', PropertyType::Building->value)
        ->set('address', '12 rue Ibn Battouta')
        ->set('city', 'Casablanca')
        ->set('postal_code', '20250')
        ->set('description', 'Immeuble de quatre appartements.')
        ->call('save')
        ->assertHasNoErrors();

    $property = Property::firstOrFail();

    expect($property->name)->toBe('Résidence Al Amal')
        ->and($property->type)->toBe(PropertyType::Building)
        ->and($property->city)->toBe('Casablanca');
});

test('a property requires a name, type, address and city', function () {
    Livewire::test(Form::class)
        ->set('name', '')
        ->set('type', '')
        ->set('address', '')
        ->set('city', '')
        ->call('save')
        ->assertHasErrors(['name', 'type', 'address', 'city']);

    expect(Property::count())->toBe(0);
});

test('a property can be edited', function () {
    $property = Property::factory()->create();

    Livewire::test(Form::class, ['property' => $property])
        ->assertSet('name', $property->name)
        ->set('name', 'Nouveau nom')
        ->call('save')
        ->assertHasNoErrors();

    expect($property->fresh()->name)->toBe('Nouveau nom');
});

test('a property without an active contract can be archived and restored', function () {
    $property = Property::factory()->create();

    Livewire::test(Show::class, ['property' => $property])
        ->call('archive');

    expect($property->fresh()->isArchived())->toBeTrue();

    Livewire::test(Show::class, ['property' => $property])
        ->call('restore');

    expect($property->fresh()->isArchived())->toBeFalse();
});

test('a property with an active contract cannot be archived', function () {
    $property = Property::factory()->create();
    $unit = Unit::factory()->for($property)->create();

    RentalContract::factory()
        ->for($unit)
        ->for(Tenant::factory())
        ->create(['status' => ContractStatus::Active]);

    Livewire::test(Show::class, ['property' => $property])
        ->call('archive');

    expect($property->fresh()->isArchived())->toBeFalse();
});

test('the property detail page shows the current tenant of each unit', function () {
    $property = Property::factory()->create();
    $unit = Unit::factory()->for($property)->create();
    $tenant = Tenant::factory()->create();

    RentalContract::factory()
        ->for($unit)
        ->for($tenant)
        ->create([
            'status' => ContractStatus::Active,
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => null,
        ]);

    Livewire::test(Show::class, ['property' => $property])
        ->assertSee($unit->name)
        ->assertSee($tenant->full_name);
});

test('the property list can be searched and filtered', function () {
    Property::factory()->create([
        'name' => 'Résidence Alpha',
        'city' => 'Rabat',
        'type' => PropertyType::Apartment,
    ]);
    Property::factory()->create([
        'name' => 'Résidence Beta',
        'city' => 'Casablanca',
        'type' => PropertyType::Office,
    ]);
    Property::factory()->create([
        'name' => 'Maison Gamma',
        'city' => 'Rabat',
        'type' => PropertyType::House,
    ]);

    Livewire::test(Index::class)
        ->set('search', 'Alpha')
        ->assertSee('Résidence Alpha')
        ->assertDontSee('Résidence Beta');

    Livewire::test(Index::class)
        ->set('type', PropertyType::House->value)
        ->assertSee('Maison Gamma')
        ->assertDontSee('Résidence Alpha');
});

test('archived properties are hidden from the default list', function () {
    Property::factory()->create(['name' => 'Bien actif']);
    Property::factory()->archived()->create(['name' => 'Bien archivé']);

    Livewire::test(Index::class)
        ->assertSee('Bien actif')
        ->assertDontSee('Bien archivé');

    Livewire::test(Index::class)
        ->set('status', 'archived')
        ->assertSee('Bien archivé')
        ->assertDontSee('Bien actif');
});
