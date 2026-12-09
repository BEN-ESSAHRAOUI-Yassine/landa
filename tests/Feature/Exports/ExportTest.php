<?php

use App\Enums\PaymentComponentKind;
use App\Enums\PaymentMethod;
use App\Models\BillCategory;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Services\Bills\BillRecorder;
use App\Services\Exports\ExportService;
use App\Services\Payments\TenantPaymentRecorder;
use App\Services\Reports\ReportPeriod;
use App\Support\Exports\CsvWriter;
use App\Support\Exports\XlsxWriter;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-03-15 12:00:00'));
    $this->actingAs(User::factory()->create());
});

function exportScenario(): array
{
    $property = Property::factory()->create(['name' => 'Résidence Export']);
    $unit = Unit::factory()->for($property)->create(['name' => 'Chambre 1']);
    $tenant = Tenant::factory()->create(['full_name' => 'Locataire Export']);
    $contract = RentalContract::factory()->for($unit)->for($tenant)->create(['monthly_rent' => 90000]);
    $other = Tenant::factory()->create(['full_name' => 'Autre Locataire']);

    $payment = app(TenantPaymentRecorder::class)->record($tenant, [
        'rental_contract_id' => $contract->id,
        'unit_id' => $unit->id,
        'amount' => 100000,
        'payment_date' => '2026-03-10',
        'payment_method' => PaymentMethod::Cash,
    ], [
        ['label' => 'Loyer', 'kind' => PaymentComponentKind::Rent, 'amount' => 90000, 'included_in_total' => true],
        ['label' => 'Eau incluse', 'kind' => PaymentComponentKind::Water, 'amount' => 5000, 'included_in_total' => true],
        ['label' => 'Électricité incluse', 'kind' => PaymentComponentKind::Electricity, 'amount' => 5000, 'included_in_total' => true],
    ]);

    $category = BillCategory::factory()->create(['name' => 'Eau export']);
    $bill = app(BillRecorder::class)->create([
        'property_id' => $property->id,
        'bill_category_id' => $category->id,
        'title' => 'Facture eau export',
        'amount' => 30000,
        'issue_date' => '2026-03-12',
    ]);

    return compact('property', 'tenant', 'other', 'contract', 'payment', 'bill', 'category');
}

test('the xlsx writer creates a valid workbook', function () {
    $binary = XlsxWriter::make('Test', ['Nom', 'Montant'], [['Loyer', '1 000,00 DH']]);

    expect($binary)->toStartWith('PK');
});

test('the csv writer emits a utf-8 bom', function () {
    $csv = CsvWriter::make(['Nom', 'Montant'], [['Loyer', '1 000,00 DH']]);

    expect(substr($csv, 0, 3))->toBe("\xEF\xBB\xBF")
        ->and($csv)->toContain('"1 000,00 DH"');
});

test('data exports contain the new financial datasets', function () {
    exportScenario();
    $exports = app(ExportService::class);

    $payments = $exports->csv('payments', CarbonImmutable::parse('2026-03-01'), CarbonImmutable::parse('2026-03-31'));
    $bills = $exports->csv('bills');
    $allocations = $exports->csv('bill_allocations');

    expect($payments->content)->toContain('Locataire Export')
        ->and($bills->content)->toContain('Facture eau export')
        ->and($allocations->filename)->toEndWith('.csv');
});

test('pdf reports generate readable documents', function () {
    $scenario = exportScenario();
    $exports = app(ExportService::class);
    $period = ReportPeriod::fromInputs('custom', '2026-03-01', '2026-03-31');

    $documents = [
        $exports->pdf('payments_report', $period, $scenario['property']->id),
        $exports->pdf('bills_report', $period, $scenario['property']->id),
        $exports->pdf('outstanding_report', $period, $scenario['property']->id),
        $exports->pdf('tenant_statement', $period, null, $scenario['tenant']->id),
    ];

    foreach ($documents as $document) {
        expect($document->mime)->toBe('application/pdf')
            ->and($document->content)->toStartWith('%PDF-1.4')
            ->and($document->content)->toContain('%%EOF');
    }
});

test('the exports page and downloads work for the owner', function () {
    $scenario = exportScenario();

    $this->get(route('exports.index'))->assertOk()->assertSee(__('exports.data_exports'));

    $this->get(route('exports.download', ['format' => 'csv', 'dataset' => 'payments']))
        ->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');

    $this->get(route('exports.download', ['format' => 'xlsx', 'dataset' => 'bills']))
        ->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $this->get(route('exports.download', ['format' => 'pdf', 'report' => 'payments_report']))
        ->assertOk()->assertHeader('content-type', 'application/pdf');

    expect($scenario['payment']->amount)->toBe(100000);
});

test('guests cannot download exports', function () {
    auth()->logout();

    $this->get(route('exports.index'))->assertRedirect(route('login'));
    $this->get(route('exports.download', ['format' => 'csv', 'dataset' => 'payments']))
        ->assertRedirect(route('login'));
});
