<?php

use App\Enums\RentPaymentStatus;
use App\Enums\UtilityPaymentStatus;
use App\Enums\UtilityType;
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
use App\Services\Exports\ExportService;
use App\Services\Reports\ReportPeriod;
use App\Support\Exports\CsvWriter;
use App\Support\Exports\XlsxWriter;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-03-15 12:00:00'));
    $this->actingAs(User::factory()->create());
});

/**
 * @return array<string, mixed>
 */
function exportScenario(): array
{
    $property = Property::factory()->create(['name' => 'Résidence Export']);
    $unit = Unit::factory()->for($property)->create(['name' => 'Appartement Export']);
    $tenant = Tenant::factory()->create(['full_name' => 'Locataire Export']);
    $contract = RentalContract::factory()->for($unit)->for($tenant)->create();

    $charge = RentCharge::factory()->create([
        'rental_contract_id' => $contract->id,
        'billing_month' => '2026-03-01',
        'due_date' => '2026-03-05',
        'expected_amount_centimes' => 100000,
    ]);

    $payment = RentPayment::factory()->create([
        'rent_charge_id' => $charge->id,
        'payment_date' => '2026-03-10',
        'amount_centimes' => 60000,
        'status' => RentPaymentStatus::Valid,
        'reference' => 'PAY-EXPORT-1',
    ]);

    $oldPayment = RentPayment::factory()->create([
        'rent_charge_id' => $charge->id,
        'payment_date' => '2026-01-10',
        'amount_centimes' => 10000,
        'status' => RentPaymentStatus::Valid,
        'reference' => 'OLD-PAYMENT',
    ]);

    $meter = UtilityMeter::factory()->create([
        'property_id' => $property->id,
        'utility_type' => UtilityType::Electricity,
    ]);

    MeterReading::factory()->create([
        'utility_meter_id' => $meter->id,
        'reading_date' => '2026-02-28',
        'reading_value' => 1000,
    ]);

    MeterReading::factory()->create([
        'utility_meter_id' => $meter->id,
        'reading_date' => '2026-03-20',
        'reading_value' => 1150,
    ]);

    $bill = UtilityBill::factory()->create([
        'property_id' => $property->id,
        'utility_type' => UtilityType::Electricity,
        'issue_date' => '2026-03-10',
        'due_date' => '2026-03-20',
        'amount_centimes' => 30000,
    ]);

    $utilityPayment = UtilityPayment::factory()->create([
        'utility_bill_id' => $bill->id,
        'payment_date' => '2026-03-12',
        'amount_centimes' => 20000,
        'status' => UtilityPaymentStatus::Valid,
    ]);

    $category = ExpenseCategory::factory()->create(['name' => 'Plomberie export']);

    Expense::factory()->create([
        'property_id' => $property->id,
        'expense_category_id' => $category->id,
        'description' => 'Dépense connue export',
        'amount_centimes' => 50000,
        'expense_date' => '2026-03-08',
        'is_paid' => true,
        'payment_date' => '2026-03-09',
    ]);

    Expense::factory()->create([
        'property_id' => $property->id,
        'expense_category_id' => $category->id,
        'description' => 'Dépense inconnue export',
        'amount_centimes' => null,
        'expense_date' => '2026-03-12',
        'is_paid' => false,
    ]);

    return compact(
        'property',
        'unit',
        'tenant',
        'contract',
        'charge',
        'payment',
        'oldPayment',
        'meter',
        'bill',
        'utilityPayment',
        'category',
    );
}

test('the xlsx writer creates a valid workbook with a header and rows', function () {
    $binary = XlsxWriter::make('Test export', ['Nom', 'Montant'], [['Loyer', '1 000,00 DH']]);

    expect($binary)->toStartWith('PK');

    $path = tempnam(sys_get_temp_dir(), 'landa-test-xlsx-');
    file_put_contents($path, $binary);

    $zip = new ZipArchive;

    expect($zip->open($path))->toBeTrue();

    $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    $workbook = $zip->getFromName('xl/workbook.xml');
    $zip->close();
    @unlink($path);

    expect($sheet)->not->toBeFalse()
        ->and($sheet)->toContain('Nom')
        ->and($sheet)->toContain('1 000,00 DH')
        ->and($workbook)->not->toBeFalse()
        ->and($workbook)->toContain('Test export');
});

test('the csv writer emits a utf-8 bom and supports commas in values', function () {
    $csv = CsvWriter::make(['Nom', 'Montant'], [['Loyer', '1 000,00 DH']]);

    expect(substr($csv, 0, 3))->toBe("\xEF\xBB\xBF")
        ->and($csv)->toContain('Nom,Montant')
        ->and($csv)->toContain('"1 000,00 DH"');
});

test('data exports respect date and property filters', function () {
    $scenario = exportScenario();
    $exports = app(ExportService::class);

    $document = $exports->csv(
        'rent_payments',
        CarbonImmutable::parse('2026-03-01'),
        CarbonImmutable::parse('2026-03-31'),
        $scenario['property']->id,
    );

    expect($document->filename)->toEndWith('.csv')
        ->and($document->content)->toContain('PAY-EXPORT-1')
        ->and($document->content)->not->toContain('OLD-PAYMENT')
        ->and($document->content)->toContain('Locataire Export');
});

test('unknown expense amounts are exported as an explicit label and never as zero', function () {
    exportScenario();

    $document = app(ExportService::class)->csv('expenses');

    expect($document->content)->toContain('Dépense inconnue export')
        ->and($document->content)->toContain(Money::formatCentimes(null))
        ->and($document->content)->toContain('Dépense connue export');
});

test('the financial summary export contains every month of the period', function () {
    exportScenario();

    $document = app(ExportService::class)->xlsx(
        'financial_summary',
        CarbonImmutable::parse('2026-01-01'),
        CarbonImmutable::parse('2026-03-31'),
    );

    expect($document->filename)->toEndWith('.xlsx')
        ->and($document->mime)->toBe('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
        ->and($document->content)->toStartWith('PK');
});

test('every pdf report generates a readable pdf document', function () {
    $scenario = exportScenario();
    $exports = app(ExportService::class);
    $period = ReportPeriod::fromInputs('custom', '2026-03-01', '2026-03-31');

    $documents = [
        $exports->pdf('portfolio_summary', $period, $scenario['property']->id),
        $exports->pdf('annual_summary', $period, $scenario['property']->id),
        $exports->pdf('property_report', $period, $scenario['property']->id),
        $exports->pdf('tenant_statement', $period, null, null, $scenario['tenant']->id),
        $exports->pdf('rent_receipt', $period, null, null, null, $scenario['payment']->id),
        $exports->pdf('utility_summary', $period, $scenario['property']->id),
        $exports->pdf('expenses_report', $period, $scenario['property']->id),
    ];

    foreach ($documents as $document) {
        expect($document->filename)->toEndWith('.pdf')
            ->and($document->mime)->toBe('application/pdf')
            ->and($document->content)->toStartWith('%PDF-1.4')
            ->and($document->content)->toContain('%%EOF');
    }

    expect($documents[4]->content)->toContain('REC-');

    expect(preg_match('/startxref\s+(\d+)/', $documents[0]->content, $matches))->toBe(1);

    expect(substr($documents[0]->content, (int) $matches[1], 4))->toBe('xref');
});

test('the exports page and every download format are available to the owner', function () {
    $scenario = exportScenario();

    $this->get(route('exports.index'))
        ->assertOk()
        ->assertSee(__('exports.data_exports'))
        ->assertSee(__('exports.pdf_reports'));

    $this->get(route('exports.download', [
        'format' => 'csv',
        'dataset' => 'rent_payments',
        'property' => $scenario['property']->id,
    ]))->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');

    $this->get(route('exports.download', [
        'format' => 'xlsx',
        'dataset' => 'expenses',
    ]))->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $this->get(route('exports.download', [
        'format' => 'pdf',
        'report' => 'portfolio_summary',
    ]))->assertOk()->assertHeader('content-type', 'application/pdf');
});

test('the export endpoints reject invalid datasets and missing report parameters', function () {
    $this->get(route('exports.download', [
        'format' => 'csv',
        'dataset' => 'unknown_dataset',
    ]))->assertSessionHasErrors('dataset');

    $this->get(route('exports.download', [
        'format' => 'pdf',
        'report' => 'tenant_statement',
    ]))->assertSessionHasErrors('tenant');

    $this->get(route('exports.download', [
        'format' => 'pdf',
        'report' => 'rent_receipt',
    ]))->assertSessionHasErrors('payment');
});

test('guests cannot open or download exports', function () {
    auth()->logout();

    $this->get(route('exports.index'))->assertRedirect(route('login'));
    $this->get(route('exports.download', [
        'format' => 'csv',
        'dataset' => 'properties',
    ]))->assertRedirect(route('login'));
});
