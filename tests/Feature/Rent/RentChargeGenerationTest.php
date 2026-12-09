<?php

use App\Enums\ContractStatus;
use App\Livewire\Rent\Generate;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\RentCharge;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Services\RentChargeGenerator;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

function rentableContract(array $attributes = []): RentalContract
{
    return RentalContract::factory()
        ->for(Unit::factory())
        ->for(Tenant::factory())
        ->create(array_merge([
            'status' => ContractStatus::Active,
            'start_date' => '2026-01-01',
            'end_date' => null,
            'monthly_rent_centimes' => 450000,
            'due_day' => 5,
        ], $attributes));
}

test('an owner can generate a monthly rent charge from the generation screen', function () {
    $contract = rentableContract();

    Livewire::test(Generate::class)
        ->set('month', '2026-03')
        ->call('generate')
        ->assertHasNoErrors()
        ->assertSet('report.created', 1)
        ->assertSet('report.skipped', 0);

    $charge = RentCharge::firstOrFail();

    expect($charge->rental_contract_id)->toBe($contract->id)
        ->and($charge->billing_month->toDateString())->toBe('2026-03-01')
        ->and($charge->due_date->toDateString())->toBe('2026-03-05')
        ->and($charge->expected_amount_centimes)->toBe(450000);
});

test('the generation month is required and must be valid', function () {
    Livewire::test(Generate::class)
        ->set('month', '')
        ->call('generate')
        ->assertHasErrors('month');

    Livewire::test(Generate::class)
        ->set('month', '2026-13')
        ->call('generate')
        ->assertHasErrors('month');

    expect(RentCharge::count())->toBe(0);
});

test('generating the same month twice never duplicates a charge', function () {
    rentableContract();

    $generator = app(RentChargeGenerator::class);
    $month = Carbon::parse('2026-03-01');

    $first = $generator->generate($month);
    $second = $generator->generate($month);

    expect($first['created'])->toBe(1)
        ->and($first['skipped'])->toBe(0)
        ->and($second['created'])->toBe(0)
        ->and($second['skipped'])->toBe(1)
        ->and($second['rows'][0]['reason'])->toBe(RentChargeGenerator::REASON_ALREADY_GENERATED)
        ->and(RentCharge::count())->toBe(1);
});

test('the preview marks already generated charges as skipped', function () {
    rentableContract();

    $generator = app(RentChargeGenerator::class);
    $month = Carbon::parse('2026-03-01');

    $generator->generate($month);

    $preview = $generator->preview($month);

    expect($preview['creatable'])->toBe(0)
        ->and($preview['skipped'])->toBe(1)
        ->and($preview['rows'][0]['reason'])->toBe(RentChargeGenerator::REASON_ALREADY_GENERATED)
        ->and($preview['rows'][0]['existing'])->not->toBeNull();
});

test('a charge keeps the rent amount that applied at generation time', function () {
    $contract = rentableContract();

    $generator = app(RentChargeGenerator::class);
    $month = Carbon::parse('2026-03-01');

    $generator->generate($month);

    $charge = RentCharge::firstOrFail();

    $contract->update(['monthly_rent_centimes' => 999000]);

    $again = $generator->generate($month);

    expect($charge->fresh()->expected_amount_centimes)->toBe(450000)
        ->and($again['created'])->toBe(0)
        ->and(RentCharge::count())->toBe(1);
});

test('only active contracts covering the billing month are generated', function () {
    $active = rentableContract();
    rentableContract(['start_date' => '2026-04-01']);
    rentableContract(['status' => ContractStatus::Draft]);
    rentableContract([
        'status' => ContractStatus::Terminated,
        'start_date' => '2026-01-01',
        'end_date' => '2026-06-30',
    ]);

    $preview = app(RentChargeGenerator::class)->preview(Carbon::parse('2026-03-01'));

    expect($preview['rows'])->toHaveCount(1)
        ->and($preview['rows'][0]['contract']->id)->toBe($active->id)
        ->and($preview['creatable'])->toBe(1);
});

test('a selected contract reports why it cannot be generated', function () {
    $draft = rentableContract(['status' => ContractStatus::Draft]);
    $outside = rentableContract(['start_date' => '2026-04-01']);

    $generator = app(RentChargeGenerator::class);
    $month = Carbon::parse('2026-03-01');

    $draftPreview = $generator->preview($month, null, $draft->id);
    $outsidePreview = $generator->preview($month, null, $outside->id);

    expect($draftPreview['rows'][0]['reason'])->toBe(RentChargeGenerator::REASON_NOT_ACTIVE)
        ->and($outsidePreview['rows'][0]['reason'])->toBe(RentChargeGenerator::REASON_NOT_COVERING)
        ->and($draftPreview['creatable'])->toBe(0)
        ->and($outsidePreview['creatable'])->toBe(0);
});

test('generation can be limited to a property', function () {
    $firstProperty = Property::factory()->create();
    $firstUnit = Unit::factory()->for($firstProperty)->create();
    $firstContract = rentableContract(['unit_id' => $firstUnit->id]);

    $secondProperty = Property::factory()->create();
    $secondUnit = Unit::factory()->for($secondProperty)->create();
    rentableContract(['unit_id' => $secondUnit->id]);

    $result = app(RentChargeGenerator::class)->generate(Carbon::parse('2026-03-01'), $firstProperty->id);

    expect($result['created'])->toBe(1)
        ->and(RentCharge::count())->toBe(1)
        ->and(RentCharge::firstOrFail()->rental_contract_id)->toBe($firstContract->id);
});

test('the generation screen previews candidates before saving them', function () {
    $contract = rentableContract();

    Livewire::test(Generate::class)
        ->set('month', '2026-03')
        ->assertSee($contract->tenant->full_name)
        ->assertSee(__('rent.will_create'));

    expect(RentCharge::count())->toBe(0);
});

test('the generation screen shows skipped duplicates after generation', function () {
    rentableContract();

    Livewire::test(Generate::class)
        ->set('month', '2026-03')
        ->call('generate')
        ->assertHasNoErrors();

    Livewire::test(Generate::class)
        ->set('month', '2026-03')
        ->assertSee(__('rent.reasons.already_generated'));
});
