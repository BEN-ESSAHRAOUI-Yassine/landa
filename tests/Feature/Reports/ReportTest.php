<?php

use App\Enums\BillAllocationMethod;
use App\Enums\PaymentComponentKind;
use App\Enums\PaymentMethod;
use App\Models\Bill;
use App\Models\BillAllocation;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\Tenant;
use App\Models\TenantPayment;
use App\Models\Unit;
use App\Models\User;
use App\Services\Bills\BillAllocator;
use App\Services\Bills\BillRecorder;
use App\Services\Payments\TenantPaymentRecorder;
use App\Services\Reports\ReportPeriod;
use App\Services\Reports\ReportService;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-03-15 12:00:00'));
    $this->actingAs(User::factory()->create());
});

function financialScenario(): array
{
    $property = Property::factory()->create(['name' => 'Résidence Test']);
    $unit = Unit::factory()->for($property)->create(['name' => 'Chambre 1']);
    $tenant = Tenant::factory()->create(['full_name' => 'Locataire A']);
    $contract = RentalContract::factory()->for($unit)->for($tenant)->create([
        'monthly_rent' => 90000,
        'agreed_payment' => 100000,
        'payment_arrangement' => [
            ['label' => 'Loyer', 'kind' => 'rent', 'amount' => 90000, 'included_in_total' => true],
            ['label' => 'Eau incluse', 'kind' => 'water', 'amount' => 5000, 'included_in_total' => true],
            ['label' => 'Électricité incluse', 'kind' => 'electricity', 'amount' => 5000, 'included_in_total' => true],
        ],
    ]);

    $otherTenant = Tenant::factory()->create(['full_name' => 'Locataire B']);
    $otherUnit = Unit::factory()->for($property)->create(['name' => 'Chambre 2']);
    $otherContract = RentalContract::factory()->for($otherUnit)->for($otherTenant)->create([
        'monthly_rent' => 90000,
        'agreed_payment' => 90000,
    ]);

    return compact('property', 'unit', 'tenant', 'contract', 'otherTenant', 'otherUnit', 'otherContract');
}

test('a 1000 payment is broken down into 900 rent and 50 + 50 included utilities and stays 1000', function () {
    $scenario = financialScenario();

    $payment = app(TenantPaymentRecorder::class)->record($scenario['tenant'], [
        'rental_contract_id' => $scenario['contract']->id,
        'unit_id' => $scenario['unit']->id,
        'amount' => 100000,
        'payment_date' => '2026-03-10',
        'payment_method' => PaymentMethod::Cash,
    ], [
        ['label' => 'Loyer', 'kind' => PaymentComponentKind::Rent, 'amount' => 90000, 'included_in_total' => true],
        ['label' => 'Eau incluse', 'kind' => PaymentComponentKind::Water, 'amount' => 5000, 'included_in_total' => true],
        ['label' => 'Électricité incluse', 'kind' => PaymentComponentKind::Electricity, 'amount' => 5000, 'included_in_total' => true],
    ]);

    expect($payment->amount)->toBe(100000)
        ->and($payment->components)->toHaveCount(3)
        ->and($payment->components->sum('amount'))->toBe(100000)
        ->and($payment->components->where('kind', PaymentComponentKind::Water)->first()->included_in_total)->toBeTrue();

    expect(BillAllocation::count())->toBe(0);
});

test('included utilities do not create automatic tenant debt when a bill is recorded', function () {
    $scenario = financialScenario();

    $payment = app(TenantPaymentRecorder::class)->record($scenario['tenant'], [
        'rental_contract_id' => $scenario['contract']->id,
        'unit_id' => $scenario['unit']->id,
        'amount' => 100000,
        'payment_date' => '2026-03-10',
        'payment_method' => PaymentMethod::Cash,
    ], [
        ['label' => 'Loyer', 'kind' => PaymentComponentKind::Rent, 'amount' => 90000, 'included_in_total' => true],
        ['label' => 'Eau incluse', 'kind' => PaymentComponentKind::Water, 'amount' => 5000, 'included_in_total' => true],
        ['label' => 'Électricité incluse', 'kind' => PaymentComponentKind::Electricity, 'amount' => 5000, 'included_in_total' => true],
    ]);

    app(BillRecorder::class)->create([
        'property_id' => $scenario['property']->id,
        'title' => 'Facture eau',
        'amount' => 30000,
        'issue_date' => '2026-03-12',
    ]);

    expect($payment->components()->count())->toBe(3)
        ->and(BillAllocation::count())->toBe(0)
        ->and(Bill::firstOrFail()->allocations()->count())->toBe(0);
});

test('a landlord can split a 300 water bill among selected tenants and leave part unallocated', function () {
    $scenario = financialScenario();

    $bill = app(BillRecorder::class)->create([
        'property_id' => $scenario['property']->id,
        'title' => 'Facture eau',
        'amount' => 30000,
        'issue_date' => '2026-03-12',
    ]);

    app(BillAllocator::class)->allocate($bill, [
        ['tenant_id' => $scenario['tenant']->id, 'unit_id' => $scenario['unit']->id, 'amount' => 10000, 'method' => BillAllocationMethod::Custom],
        ['tenant_id' => $scenario['otherTenant']->id, 'unit_id' => $scenario['otherUnit']->id, 'amount' => 10000, 'method' => BillAllocationMethod::Custom],
    ]);

    $bill->load('allocations');

    expect($bill->allocations)->toHaveCount(2)
        ->and((int) $bill->allocations->sum('amount'))->toBe(20000)
        ->and($bill->amount - (int) $bill->allocations->sum('amount'))->toBe(10000);
});

test('a tenant can settle one allocation in multiple installments', function () {
    $scenario = financialScenario();
    $bill = app(BillRecorder::class)->create([
        'property_id' => $scenario['property']->id,
        'title' => 'Facture eau',
        'amount' => 30000,
        'issue_date' => '2026-03-12',
    ]);

    $allocated = app(BillAllocator::class)->allocate($bill, [
        ['tenant_id' => $scenario['tenant']->id, 'amount' => 20000, 'method' => BillAllocationMethod::Custom],
    ])[0];

    $recorder = app(TenantPaymentRecorder::class);

    foreach ([5000, 5000] as $amount) {
        $payment = $recorder->record($scenario['tenant'], [
            'rental_contract_id' => $scenario['contract']->id,
            'amount' => $amount,
            'payment_date' => '2026-03-13',
            'payment_method' => PaymentMethod::Cash,
        ], [[
            'label' => 'Facture eau',
            'kind' => PaymentComponentKind::Other,
            'amount' => $amount,
            'included_in_total' => false,
            'bill_allocation_id' => $allocated->id,
        ]]);

        expect($payment->amount)->toBe($amount);
    }

    $allocated->refresh();

    expect($allocated->paidAmount())->toBe(10000)
        ->and($allocated->balance())->toBe(10000);
});

test('unknown bill amounts stay null and are excluded from monetary totals', function () {
    $scenario = financialScenario();

    app(BillRecorder::class)->create([
        'property_id' => $scenario['property']->id,
        'title' => 'Facture inconnue',
        'amount' => null,
        'issue_date' => '2026-03-12',
    ]);

    $period = ReportPeriod::fromInputs('current_month');
    $kpis = app(ReportService::class)->kpis($period);

    expect(Bill::firstOrFail()->amount)->toBeNull()
        ->and($kpis['bill_expenses'])->toBe(0)
        ->and($kpis['unknown_bills'])->toBe(1);
});

test('editing a payment breakdown keeps the received amount and does not duplicate money', function () {
    $scenario = financialScenario();
    $recorder = app(TenantPaymentRecorder::class);

    $payment = $recorder->record($scenario['tenant'], [
        'rental_contract_id' => $scenario['contract']->id,
        'amount' => 100000,
        'payment_date' => '2026-03-10',
        'payment_method' => PaymentMethod::Cash,
    ], [
        ['label' => 'Loyer', 'kind' => PaymentComponentKind::Rent, 'amount' => 100000, 'included_in_total' => true],
    ]);

    $recorder->updateBreakdown($payment, [
        ['label' => 'Loyer', 'kind' => PaymentComponentKind::Rent, 'amount' => 90000, 'included_in_total' => true],
        ['label' => 'Eau incluse', 'kind' => PaymentComponentKind::Water, 'amount' => 10000, 'included_in_total' => true],
    ]);

    expect($payment->refresh()->amount)->toBe(100000)
        ->and(TenantPayment::count())->toBe(1)
        ->and($payment->components()->count())->toBe(2);
});

test('reports separate payments, rent, included utilities and bill expenses without double counting', function () {
    $scenario = financialScenario();

    app(TenantPaymentRecorder::class)->record($scenario['tenant'], [
        'rental_contract_id' => $scenario['contract']->id,
        'amount' => 100000,
        'payment_date' => '2026-03-10',
        'payment_method' => PaymentMethod::Cash,
    ], [
        ['label' => 'Loyer', 'kind' => PaymentComponentKind::Rent, 'amount' => 90000, 'included_in_total' => true],
        ['label' => 'Eau incluse', 'kind' => PaymentComponentKind::Water, 'amount' => 5000, 'included_in_total' => true],
        ['label' => 'Électricité incluse', 'kind' => PaymentComponentKind::Electricity, 'amount' => 5000, 'included_in_total' => true],
    ]);

    app(BillRecorder::class)->create([
        'property_id' => $scenario['property']->id,
        'title' => 'Facture eau réelle',
        'amount' => 30000,
        'issue_date' => '2026-03-12',
    ]);

    $period = ReportPeriod::fromInputs('current_month');
    $kpis = app(ReportService::class)->kpis($period);

    expect($kpis['payments_received'])->toBe(100000)
        ->and($kpis['rent_income'])->toBe(90000)
        ->and($kpis['included_water'])->toBe(5000)
        ->and($kpis['included_electricity'])->toBe(5000)
        ->and($kpis['bill_expenses'])->toBe(30000);
});

test('different tenants can have different payment arrangements', function () {
    $scenario = financialScenario();

    expect($scenario['contract']->agreed_payment)->toBe(100000)
        ->and($scenario['otherContract']->agreed_payment)->toBe(90000)
        ->and($scenario['contract']->payment_arrangement)->toHaveCount(3);
});

test('guests cannot access the new financial screens', function () {
    auth()->logout();

    foreach (['payments.index', 'payments.create', 'bills.index', 'bills.create', 'bill-categories.index', 'reports.index'] as $route) {
        $this->get(route($route))->assertRedirect(route('login'));
    }
});
