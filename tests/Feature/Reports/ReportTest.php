<?php

use App\Enums\ContractStatus;
use App\Enums\RentPaymentStatus;
use App\Enums\UtilityPaymentStatus;
use App\Enums\UtilityType;
use App\Livewire\Dashboard;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\MeterReading;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\RentCharge;
use App\Models\RentPayment;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Models\UtilityBill;
use App\Models\UtilityMeter;
use App\Models\UtilityPayment;
use App\Services\Reports\ReportPeriod;
use App\Services\Reports\ReportService;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-03-15 12:00:00'));
    $this->actingAs(User::factory()->create());
});

/**
 * @return array<string, mixed>
 */
function reportScenario(): array
{
    $property = Property::factory()->create(['name' => 'Résidence Test']);
    $unit = Unit::factory()->for($property)->create(['name' => 'Appartement 1']);
    $tenant = Tenant::factory()->create(['full_name' => 'Nadia Test']);
    $contract = RentalContract::factory()
        ->for($unit)
        ->for($tenant)
        ->create(['status' => ContractStatus::Active]);

    $marchCharge = RentCharge::factory()->create([
        'rental_contract_id' => $contract->id,
        'billing_month' => '2026-03-01',
        'due_date' => '2026-03-05',
        'expected_amount_centimes' => 100000,
    ]);

    RentPayment::factory()->create([
        'rent_charge_id' => $marchCharge->id,
        'payment_date' => '2026-03-10',
        'amount_centimes' => 60000,
        'status' => RentPaymentStatus::Valid,
    ]);

    $februaryCharge = RentCharge::factory()->create([
        'rental_contract_id' => $contract->id,
        'billing_month' => '2026-02-01',
        'due_date' => '2026-02-05',
        'expected_amount_centimes' => 100000,
    ]);

    RentPayment::factory()->create([
        'rent_charge_id' => $februaryCharge->id,
        'payment_date' => '2026-02-10',
        'amount_centimes' => 40000,
        'status' => RentPaymentStatus::Valid,
    ]);

    $category = ExpenseCategory::factory()->create(['name' => 'Plomberie']);

    $paidExpense = Expense::factory()->create([
        'property_id' => $property->id,
        'expense_category_id' => $category->id,
        'description' => 'Réparation plomberie',
        'amount_centimes' => 50000,
        'expense_date' => '2026-03-08',
        'is_paid' => true,
        'payment_date' => '2026-03-09',
    ]);

    Expense::factory()->create([
        'property_id' => $property->id,
        'expense_category_id' => $category->id,
        'description' => 'Travaux à payer',
        'amount_centimes' => 30000,
        'expense_date' => '2026-03-11',
        'is_paid' => false,
        'payment_date' => null,
    ]);

    Expense::factory()->create([
        'property_id' => $property->id,
        'expense_category_id' => $category->id,
        'description' => 'Devis en attente',
        'amount_centimes' => null,
        'expense_date' => '2026-03-12',
        'is_paid' => true,
        'payment_date' => '2026-03-12',
    ]);

    $electricityMeter = UtilityMeter::factory()->create([
        'property_id' => $property->id,
        'utility_type' => UtilityType::Electricity,
    ]);

    MeterReading::factory()->create([
        'utility_meter_id' => $electricityMeter->id,
        'reading_date' => '2026-02-28',
        'reading_value' => 1000,
    ]);

    MeterReading::factory()->create([
        'utility_meter_id' => $electricityMeter->id,
        'reading_date' => '2026-03-31',
        'reading_value' => 1150,
    ]);

    $waterMeter = UtilityMeter::factory()->water()->create([
        'property_id' => $property->id,
    ]);

    MeterReading::factory()->create([
        'utility_meter_id' => $waterMeter->id,
        'reading_date' => '2026-02-28',
        'reading_value' => 50,
    ]);

    MeterReading::factory()->create([
        'utility_meter_id' => $waterMeter->id,
        'reading_date' => '2026-03-20',
        'reading_value' => 70,
    ]);

    $electricityBill = UtilityBill::factory()->create([
        'property_id' => $property->id,
        'utility_type' => UtilityType::Electricity,
        'issue_date' => '2026-03-10',
        'due_date' => '2026-03-20',
        'amount_centimes' => 30000,
    ]);

    UtilityPayment::factory()->create([
        'utility_bill_id' => $electricityBill->id,
        'payment_date' => '2026-03-12',
        'amount_centimes' => 20000,
        'status' => UtilityPaymentStatus::Valid,
    ]);

    $waterBill = UtilityBill::factory()->create([
        'property_id' => $property->id,
        'utility_type' => UtilityType::Water,
        'issue_date' => '2026-03-11',
        'due_date' => '2026-03-21',
        'amount_centimes' => 20000,
    ]);

    UtilityPayment::factory()->create([
        'utility_bill_id' => $waterBill->id,
        'payment_date' => '2026-03-13',
        'amount_centimes' => 15000,
        'status' => UtilityPaymentStatus::Valid,
    ]);

    return compact(
        'property',
        'unit',
        'tenant',
        'contract',
        'marchCharge',
        'februaryCharge',
        'category',
        'paidExpense',
        'electricityMeter',
        'waterMeter',
        'electricityBill',
        'waterBill',
    );
}

test('report periods resolve presets and guard invalid custom ranges', function () {
    $current = ReportPeriod::fromInputs('current_month');
    $previous = ReportPeriod::fromInputs('previous_month');
    $quarter = ReportPeriod::fromInputs('current_quarter');
    $year = ReportPeriod::fromInputs('current_year');
    $custom = ReportPeriod::fromInputs('custom', '2026-01-10', '2026-01-20');
    $invalid = ReportPeriod::fromInputs('custom', '2026-05-01', '2026-04-01');

    expect($current->start->toDateString())->toBe('2026-03-01')
        ->and($current->end->toDateString())->toBe('2026-03-31')
        ->and($previous->start->toDateString())->toBe('2026-02-01')
        ->and($previous->end->toDateString())->toBe('2026-02-28')
        ->and($quarter->start->toDateString())->toBe('2026-01-01')
        ->and($quarter->end->toDateString())->toBe('2026-03-31')
        ->and($year->start->toDateString())->toBe('2026-01-01')
        ->and($year->end->toDateString())->toBe('2026-12-31')
        ->and($custom->start->toDateString())->toBe('2026-01-10')
        ->and($custom->end->toDateString())->toBe('2026-01-20')
        ->and($invalid->preset)->toBe('current_month');
});

test('the rent report calculates expected, collected and outstanding rent', function () {
    reportScenario();

    $period = ReportPeriod::fromInputs('current_month');
    $report = app(ReportService::class)->rentReport($period);

    expect($report['expected'])->toBe(100000)
        ->and($report['collected'])->toBe(60000)
        ->and($report['outstanding'])->toBe(100000)
        ->and($report['overdue'])->toBe(40000)
        ->and($report['collection_rate'])->toBe(60.0);

    $propertyRow = collect($report['by_property'])->firstWhere('label', 'Résidence Test');

    expect($propertyRow['expected'])->toBe(100000)
        ->and($propertyRow['collected'])->toBe(60000)
        ->and($propertyRow['outstanding'])->toBe(100000);

    $tenantRow = collect($report['by_tenant'])->firstWhere('label', 'Nadia Test');

    expect($tenantRow['expected'])->toBe(100000)
        ->and($tenantRow['collected'])->toBe(60000);
});

test('the utility report separates invoices, cash payments, balances and consumption', function () {
    $scenario = reportScenario();

    $period = ReportPeriod::fromInputs('current_month');
    $report = app(ReportService::class)->utilityReport($period);

    expect($report['invoices']['electricity'])->toBe(30000)
        ->and($report['invoices']['water'])->toBe(20000)
        ->and($report['invoice_counts']['electricity'])->toBe(1)
        ->and($report['invoice_counts']['water'])->toBe(1)
        ->and($report['payments']['electricity'])->toBe(20000)
        ->and($report['payments']['water'])->toBe(15000)
        ->and($report['outstanding']['electricity'])->toBe(10000)
        ->and($report['outstanding']['water'])->toBe(5000)
        ->and($report['consumption']['electricity'])->toBe(150.0)
        ->and($report['consumption']['water'])->toBe(20.0);

    $electricityOnly = app(ReportService::class)->utilityReport(
        $period,
        null,
        UtilityType::Electricity,
    );

    expect($electricityOnly['invoices']['water'])->toBe(0)
        ->and($electricityOnly['payments']['water'])->toBe(0)
        ->and($electricityOnly['consumption']['water'])->toBe(0.0)
        ->and($scenario['waterBill']->amount_centimes)->toBe(20000);
});

test('the expense report excludes unknown amounts from totals and counts them separately', function () {
    reportScenario();

    $period = ReportPeriod::fromInputs('current_month');
    $report = app(ReportService::class)->expenseReport($period);

    expect($report['known_total'])->toBe(80000)
        ->and($report['paid_total'])->toBe(50000)
        ->and($report['unpaid_total'])->toBe(30000)
        ->and($report['paid_count'])->toBe(1)
        ->and($report['unpaid_count'])->toBe(1)
        ->and($report['unknown_count'])->toBe(1)
        ->and($report['total_count'])->toBe(3);

    $categoryRow = collect($report['by_category'])->firstWhere('label', 'Plomberie');

    expect($categoryRow['known'])->toBe(80000)
        ->and($categoryRow['count'])->toBe(3);
});

test('dashboard kpis use cash and obligation bases without double counting', function () {
    reportScenario();

    $period = ReportPeriod::fromInputs('current_month');
    $kpis = app(ReportService::class)->kpis($period);

    expect($kpis['total_properties'])->toBe(1)
        ->and($kpis['occupied_units'])->toBe(1)
        ->and($kpis['active_contracts'])->toBe(1)
        ->and($kpis['expected_rent'])->toBe(100000)
        ->and($kpis['collected_rent'])->toBe(60000)
        ->and($kpis['outstanding_rent'])->toBe(100000)
        ->and($kpis['electricity_payments'])->toBe(20000)
        ->and($kpis['water_payments'])->toBe(15000)
        ->and($kpis['expenses_paid'])->toBe(50000)
        ->and($kpis['net_cash_flow'])->toBe(-25000)
        ->and($kpis['unknown_expenses'])->toBe(1)
        ->and($kpis['collection_rate'])->toBe(60.0);
});

test('the property performance report reconciles cash flow and outstanding balances', function () {
    reportScenario();

    $period = ReportPeriod::fromInputs('current_month');
    $report = app(ReportService::class)->performanceReport($period);
    $row = $report['rows'][0];

    expect($row['property'])->toBe('Résidence Test')
        ->and($row['rent_charged'])->toBe(100000)
        ->and($row['rent_collected'])->toBe(60000)
        ->and($row['utility_payments'])->toBe(35000)
        ->and($row['expenses_paid'])->toBe(50000)
        ->and($row['net_cash_flow'])->toBe(-25000)
        ->and($row['outstanding_rent'])->toBe(100000)
        ->and($row['outstanding_utility'])->toBe(15000)
        ->and($row['unknown_expenses'])->toBe(1);

    expect($report['totals']['net_cash_flow'])->toBe(-25000)
        ->and($report['totals']['outstanding_rent'])->toBe(100000);
});

test('the annual report builds twelve monthly rows and a year-end balance', function () {
    reportScenario();

    $report = app(ReportService::class)->annualReport(2026);
    $march = collect($report['months'])->firstWhere('key', '2026-03');

    expect($report['months'])->toHaveCount(12)
        ->and($march['expected_rent'])->toBe(100000)
        ->and($march['collected_rent'])->toBe(60000)
        ->and($march['electricity_payments'])->toBe(20000)
        ->and($march['water_payments'])->toBe(15000)
        ->and($march['expenses_paid'])->toBe(50000)
        ->and($march['net_cash_flow'])->toBe(-25000)
        ->and($report['totals']['collected_rent'])->toBe(100000)
        ->and($report['outstanding_rent'])->toBe(100000)
        ->and($report['outstanding_utility'])->toBe(15000)
        ->and($report['unknown_expenses'])->toBe(1);
});

test('the reports page renders every report section', function () {
    reportScenario();

    $this->get(route('reports.index'))->assertOk()->assertSee(__('reports.rent.expected'));

    foreach (['utility', 'expenses', 'performance', 'annual'] as $section) {
        $this->get(route('reports.index', ['section' => $section]))
            ->assertOk()
            ->assertSee(__('reports.sections.'.$section));
    }
});

test('the reports page supports property and category filters', function () {
    $scenario = reportScenario();

    $this->get(route('reports.index', [
        'section' => 'expenses',
        'propertyId' => (string) $scenario['property']->id,
        'categoryId' => (string) $scenario['category']->id,
    ]))->assertOk()->assertSee('Plomberie');

    $this->get(route('reports.index', [
        'section' => 'rent',
        'propertyId' => (string) $scenario['property']->id,
    ]))->assertOk()->assertSee(__('reports.rent.by_property'));
});

test('the dashboard renders real portfolio figures and supports a property filter', function () {
    $scenario = reportScenario();

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee(__('reports.rent.expected'))
        ->assertSee(__('reports.performance.net_cash_flow'));

    Livewire::test(Dashboard::class)
        ->set('propertyId', (string) $scenario['property']->id)
        ->assertViewHas('kpis', fn (array $kpis): bool => $kpis['expected_rent'] === 100000
            && $kpis['collected_rent'] === 60000);
});
