<?php

use App\Enums\ContractStatus;
use App\Enums\UnitStatus;
use App\Livewire\Contracts\Form;
use App\Livewire\Contracts\Index;
use App\Livewire\Contracts\Show;
use App\Models\RentalContract;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Support\Money;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

function activeContractOn(Unit $unit, array $attributes = []): RentalContract
{
    return RentalContract::factory()
        ->for($unit)
        ->for(Tenant::factory())
        ->create(array_merge([
            'status' => ContractStatus::Active,
            'start_date' => '2026-01-01',
            'end_date' => null,
        ], $attributes));
}

test('an owner can create a contract and the unit becomes occupied', function () {
    $unit = Unit::factory()->create(['monthly_rent_centimes' => 450000]);
    $tenant = Tenant::factory()->create();

    Livewire::test(Form::class)
        ->set('unit_id', $unit->id)
        ->set('tenant_id', $tenant->id)
        ->set('start_date', '2026-01-01')
        ->set('monthly_rent', '4 500,00')
        ->set('deposit', '9 000,00')
        ->set('due_day', 5)
        ->set('status', ContractStatus::Active->value)
        ->call('save')
        ->assertHasNoErrors();

    $contract = RentalContract::firstOrFail();

    expect($contract->unit_id)->toBe($unit->id)
        ->and($contract->tenant_id)->toBe($tenant->id)
        ->and($contract->monthly_rent_centimes)->toBe(450000)
        ->and($contract->deposit_centimes)->toBe(900000)
        ->and($contract->status)->toBe(ContractStatus::Active)
        ->and($unit->fresh()->status)->toBe(UnitStatus::Occupied);
});

test('the contract form pre-fills the rent from the selected unit', function () {
    $unit = Unit::factory()->create(['monthly_rent_centimes' => 520000]);

    Livewire::test(Form::class)
        ->set('unit_id', $unit->id)
        ->assertSet('monthly_rent', Money::fromCentimes(520000)->format(false));
});

test('a contract requires a unit, tenant, start date, rent and due day', function () {
    Livewire::test(Form::class)
        ->set('unit_id', null)
        ->set('tenant_id', null)
        ->set('start_date', '')
        ->set('monthly_rent', '')
        ->set('due_day', 40)
        ->call('save')
        ->assertHasErrors(['unit_id', 'tenant_id', 'start_date', 'monthly_rent', 'due_day']);

    expect(RentalContract::count())->toBe(0);
});

test('a contract end date must be after the start date', function () {
    $unit = Unit::factory()->create();
    $tenant = Tenant::factory()->create();

    Livewire::test(Form::class)
        ->set('unit_id', $unit->id)
        ->set('tenant_id', $tenant->id)
        ->set('start_date', '2026-06-01')
        ->set('end_date', '2026-05-01')
        ->set('monthly_rent', '3 000')
        ->call('save')
        ->assertHasErrors('end_date');
});

test('overlapping active contracts require explicit confirmation', function () {
    $unit = Unit::factory()->create();
    activeContractOn($unit, [
        'start_date' => '2026-01-01',
        'end_date' => '2026-12-31',
    ]);

    Livewire::test(Form::class)
        ->set('unit_id', $unit->id)
        ->set('tenant_id', Tenant::factory()->create()->id)
        ->set('start_date', '2026-06-01')
        ->set('monthly_rent', '3 000')
        ->set('status', ContractStatus::Active->value)
        ->call('save')
        ->assertHasErrors('overlap_confirmed');

    expect(RentalContract::count())->toBe(1);

    Livewire::test(Form::class)
        ->set('unit_id', $unit->id)
        ->set('tenant_id', Tenant::factory()->create()->id)
        ->set('start_date', '2026-06-01')
        ->set('monthly_rent', '3 000')
        ->set('status', ContractStatus::Active->value)
        ->set('overlap_confirmed', true)
        ->call('save')
        ->assertHasNoErrors();

    expect(RentalContract::count())->toBe(2)
        ->and(RentalContract::query()->where('overlap_confirmed', true)->count())->toBe(1);
});

test('adjacent contracts that do not overlap can be created', function () {
    $unit = Unit::factory()->create();
    activeContractOn($unit, [
        'start_date' => '2025-01-01',
        'end_date' => '2025-12-31',
    ]);

    Livewire::test(Form::class)
        ->set('unit_id', $unit->id)
        ->set('tenant_id', Tenant::factory()->create()->id)
        ->set('start_date', '2026-01-01')
        ->set('monthly_rent', '3 000')
        ->set('status', ContractStatus::Active->value)
        ->call('save')
        ->assertHasNoErrors();

    expect(RentalContract::count())->toBe(2);
});

test('an inactive unit cannot receive a contract', function () {
    $unit = Unit::factory()->inactive()->create();
    $tenant = Tenant::factory()->create();

    Livewire::test(Form::class)
        ->set('unit_id', $unit->id)
        ->set('tenant_id', $tenant->id)
        ->set('start_date', '2026-01-01')
        ->set('monthly_rent', '3 000')
        ->call('save')
        ->assertHasErrors('unit_id');

    expect(RentalContract::count())->toBe(0);
});

test('a draft contract does not block another contract', function () {
    $unit = Unit::factory()->create();
    activeContractOn($unit);

    Livewire::test(Form::class)
        ->set('unit_id', $unit->id)
        ->set('tenant_id', Tenant::factory()->create()->id)
        ->set('start_date', '2026-06-01')
        ->set('monthly_rent', '3 000')
        ->set('status', ContractStatus::Draft->value)
        ->call('save')
        ->assertHasNoErrors();

    expect(RentalContract::count())->toBe(2);
});

test('a contract can be edited', function () {
    $contract = RentalContract::factory()->draft()->create();

    Livewire::test(Form::class, ['contract' => $contract])
        ->assertSet('unit_id', $contract->unit_id)
        ->set('monthly_rent', '4 000,00')
        ->set('notes', 'Loyer révisé')
        ->call('save')
        ->assertHasNoErrors();

    expect($contract->fresh()->monthly_rent_centimes)->toBe(400000)
        ->and($contract->fresh()->notes)->toBe('Loyer révisé');
});

test('the unit, tenant and status of an existing contract cannot be changed', function () {
    $contract = RentalContract::factory()->draft()->create();
    $otherUnit = Unit::factory()->create();
    $otherTenant = Tenant::factory()->create();

    Livewire::test(Form::class, ['contract' => $contract])
        ->set('unit_id', $otherUnit->id)
        ->call('save')
        ->assertHasErrors('unit_id');

    Livewire::test(Form::class, ['contract' => $contract])
        ->set('tenant_id', $otherTenant->id)
        ->call('save')
        ->assertHasErrors('tenant_id');

    Livewire::test(Form::class, ['contract' => $contract])
        ->set('status', ContractStatus::Active->value)
        ->call('save')
        ->assertHasErrors('status');

    $contract->refresh();

    expect($contract->unit_id)->not->toBe($otherUnit->id)
        ->and($contract->tenant_id)->not->toBe($otherTenant->id)
        ->and($contract->status)->toBe(ContractStatus::Draft);
});

test('completed and terminated contracts cannot be edited', function () {
    $completed = RentalContract::factory()->completed()->create();
    $terminated = RentalContract::factory()->terminated()->create();

    $this->get(route('contracts.edit', $completed))->assertForbidden();
    $this->get(route('contracts.edit', $terminated))->assertForbidden();
});

test('a draft contract cannot be activated while another contract overlaps it', function () {
    $unit = Unit::factory()->create();
    activeContractOn($unit);

    $draft = RentalContract::factory()->draft()->for($unit)->create([
        'start_date' => '2026-06-01',
    ]);

    Livewire::test(Show::class, ['contract' => $draft])
        ->call('activate')
        ->assertHasErrors('activation');

    expect($draft->fresh()->status)->toBe(ContractStatus::Draft);
});

test('a draft contract can be activated when the period is free', function () {
    $unit = Unit::factory()->create();
    $draft = RentalContract::factory()->draft()->for($unit)->create([
        'start_date' => '2026-01-01',
    ]);

    Livewire::test(Show::class, ['contract' => $draft])
        ->call('activate')
        ->assertHasNoErrors();

    expect($draft->fresh()->status)->toBe(ContractStatus::Active)
        ->and($unit->fresh()->status)->toBe(UnitStatus::Occupied);
});

test('terminating a contract keeps its history and frees the unit', function () {
    $unit = Unit::factory()->create();
    $contract = activeContractOn($unit, ['start_date' => '2026-01-01']);

    Livewire::test(Show::class, ['contract' => $contract])
        ->set('termination_date', '2026-06-30')
        ->set('termination_reason', 'Déménagement du locataire')
        ->call('terminate')
        ->assertHasNoErrors();

    $contract->refresh();

    expect($contract->status)->toBe(ContractStatus::Terminated)
        ->and($contract->terminated_at?->toDateString())->toBe('2026-06-30')
        ->and($contract->end_date?->toDateString())->toBe('2026-06-30')
        ->and($contract->termination_reason)->toBe('Déménagement du locataire')
        ->and($unit->fresh()->status)->toBe(UnitStatus::Vacant)
        ->and($contract->exists)->toBeTrue();
});

test('a contract cannot be terminated before it starts', function () {
    $contract = RentalContract::factory()->create([
        'start_date' => '2026-06-01',
        'end_date' => null,
    ]);

    Livewire::test(Show::class, ['contract' => $contract])
        ->set('termination_date', '2026-05-01')
        ->call('terminate')
        ->assertHasErrors('termination_date');

    expect($contract->fresh()->status)->toBe(ContractStatus::Active);
});

test('completing an active contract marks the unit vacant', function () {
    $unit = Unit::factory()->create();
    $contract = activeContractOn($unit);

    Livewire::test(Show::class, ['contract' => $contract])
        ->call('complete');

    expect($contract->fresh()->status)->toBe(ContractStatus::Completed)
        ->and($unit->fresh()->status)->toBe(UnitStatus::Vacant);
});

test('the contract list can be searched and filtered by status', function () {
    $contract = RentalContract::factory()->create([
        'status' => ContractStatus::Active,
        'start_date' => '2026-01-01',
    ]);

    RentalContract::factory()->draft()->create();

    Livewire::test(Index::class)
        ->set('search', $contract->tenant->full_name)
        ->assertSee($contract->tenant->full_name);

    Livewire::test(Index::class)
        ->set('status', ContractStatus::Draft->value)
        ->assertSee(ContractStatus::Draft->label())
        ->assertDontSee($contract->tenant->full_name);
});
