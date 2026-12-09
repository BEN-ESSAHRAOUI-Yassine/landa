<?php

use App\Models\Bill;
use App\Models\BillCategory;
use App\Models\Document;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\Tenant;
use App\Models\TenantPayment;
use App\Models\Unit;
use App\Models\User;
use App\Models\UtilityMeter;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('the owner can open every core module page', function () {
    $property = Property::factory()->create();
    $unit = Unit::factory()->for($property)->create();
    $tenant = Tenant::factory()->create();
    $contract = RentalContract::factory()->for($unit)->for($tenant)->create();
    $payment = TenantPayment::factory()->create(['tenant_id' => $tenant->id]);
    $meter = UtilityMeter::factory()->create(['property_id' => $property->id]);
    $waterMeter = UtilityMeter::factory()->water()->create(['property_id' => $property->id]);
    $bill = Bill::factory()->create(['property_id' => $property->id]);
    BillCategory::factory()->create();
    $document = Document::factory()->create(['property_id' => $property->id]);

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
        route('payments.index'),
        route('payments.create'),
        route('payments.show', $payment),
        route('payments.edit', $payment),
        route('bills.index'),
        route('bills.create'),
        route('bills.show', $bill),
        route('bills.edit', $bill),
        route('bill-categories.index'),
        route('electricity.index'),
        route('electricity.meters.create'),
        route('electricity.meters.show', $meter),
        route('electricity.meters.edit', $meter),
        route('water.index'),
        route('water.meters.create'),
        route('water.meters.show', $waterMeter),
        route('water.meters.edit', $waterMeter),
        route('documents.index'),
        route('documents.create'),
        route('documents.show', $document),
        route('documents.edit', $document),
        route('reports.index'),
        route('exports.index'),
        route('backups.index'),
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
