<?php

use App\Models\Property;
use App\Models\RentalContract;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('the owner can open every core module page', function () {
    $property = Property::factory()->create();
    $unit = Unit::factory()->for($property)->create();
    $tenant = Tenant::factory()->create();
    $contract = RentalContract::factory()->for($unit)->for($tenant)->create();

    $urls = [
        route('properties.index'),
        route('properties.create'),
        route('properties.show', $property),
        route('properties.edit', $property),
        route('units.create', $property),
        route('units.edit', $unit),
        route('tenants.index'),
        route('tenants.create'),
        route('tenants.show', $tenant),
        route('tenants.edit', $tenant),
        route('contracts.index'),
        route('contracts.create'),
        route('contracts.show', $contract),
        route('contracts.edit', $contract),
    ];

    foreach ($urls as $url) {
        $this->get($url)->assertOk();
    }
});

test('core module pages use a localized document title', function () {
    $property = Property::factory()->create();

    $this->get(route('properties.show', $property))
        ->assertSee('Fiche du bien - Landa', false);
});
