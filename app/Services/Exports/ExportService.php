<?php

namespace App\Services\Exports;

use App\Enums\UtilityType;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\MeterReading;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\RentCharge;
use App\Models\RentPayment;
use App\Models\Tenant;
use App\Models\UtilityBill;
use App\Models\UtilityMeter;
use App\Models\UtilityPayment;
use App\Services\Reports\ReportPeriod;
use App\Services\Reports\ReportService;
use App\Support\Exports\CsvWriter;
use App\Support\Exports\PdfDocument;
use App\Support\Exports\XlsxWriter;
use App\Support\Money;
use App\Support\Quantity;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Builds every supported export from the same filtered datasets used by the
 * interface. Amounts are formatted in MAD and unknown amounts are exported as
 * an explicit label, never as zero.
 */
class ExportService
{
    public function __construct(private readonly ReportService $reports) {}

    /**
     * @return array<string, string>
     */
    public function datasets(): array
    {
        return [
            'properties' => __('exports.datasets.properties'),
            'tenants' => __('exports.datasets.tenants'),
            'contracts' => __('exports.datasets.contracts'),
            'rent_charges' => __('exports.datasets.rent_charges'),
            'rent_payments' => __('exports.datasets.rent_payments'),
            'utility_meters' => __('exports.datasets.utility_meters'),
            'meter_readings' => __('exports.datasets.meter_readings'),
            'utility_bills' => __('exports.datasets.utility_bills'),
            'utility_payments' => __('exports.datasets.utility_payments'),
            'expense_categories' => __('exports.datasets.expense_categories'),
            'expenses' => __('exports.datasets.expenses'),
            'financial_summary' => __('exports.datasets.financial_summary'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function reports(): array
    {
        return [
            'portfolio_summary' => __('exports.reports.portfolio_summary'),
            'annual_summary' => __('exports.reports.annual_summary'),
            'property_report' => __('exports.reports.property_report'),
            'tenant_statement' => __('exports.reports.tenant_statement'),
            'rent_receipt' => __('exports.reports.rent_receipt'),
            'utility_summary' => __('exports.reports.utility_summary'),
            'expenses_report' => __('exports.reports.expenses_report'),
        ];
    }

    public function xlsx(
        string $dataset,
        ?CarbonInterface $from = null,
        ?CarbonInterface $to = null,
        ?int $propertyId = null,
        ?int $categoryId = null,
        ?UtilityType $utilityType = null,
    ): ExportDocument {
        $data = $this->datasetData($dataset, $from, $to, $propertyId, $categoryId, $utilityType);

        return new ExportDocument(
            $this->filename($dataset, 'xlsx'),
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            XlsxWriter::make($data['title'], $data['headers'], $data['rows']),
        );
    }

    public function csv(
        string $dataset,
        ?CarbonInterface $from = null,
        ?CarbonInterface $to = null,
        ?int $propertyId = null,
        ?int $categoryId = null,
        ?UtilityType $utilityType = null,
    ): ExportDocument {
        $data = $this->datasetData($dataset, $from, $to, $propertyId, $categoryId, $utilityType);

        return new ExportDocument(
            $this->filename($dataset, 'csv'),
            'text/csv; charset=UTF-8',
            CsvWriter::make($data['headers'], $data['rows']),
        );
    }

    public function pdf(
        string $report,
        ReportPeriod $period,
        ?int $propertyId = null,
        ?int $categoryId = null,
        ?int $tenantId = null,
        ?int $paymentId = null,
        ?UtilityType $utilityType = null,
    ): ExportDocument {
        $document = new PdfDocument(
            (string) __('exports.reports.'.$report),
            $period->label(),
        );

        match ($report) {
            'annual_summary' => $this->pdfAnnual($document, $period, $propertyId),
            'property_report' => $this->pdfProperty($document, $period, $propertyId),
            'tenant_statement' => $this->pdfTenantStatement($document, $period, $tenantId),
            'rent_receipt' => $this->pdfRentReceipt($document, $paymentId),
            'utility_summary' => $this->pdfUtility($document, $period, $propertyId, $utilityType),
            'expenses_report' => $this->pdfExpenses($document, $period, $propertyId, $categoryId),
            default => $this->pdfPortfolio($document, $period, $propertyId),
        };

        return new ExportDocument(
            $this->filename($report, 'pdf'),
            'application/pdf',
            $document->output(),
        );
    }

    /**
     * @return array{title: string, headers: array<int, string>, rows: array<int, array<int, string>>}
     */
    private function datasetData(
        string $dataset,
        ?CarbonInterface $from,
        ?CarbonInterface $to,
        ?int $propertyId,
        ?int $categoryId,
        ?UtilityType $utilityType,
    ): array {
        return match ($dataset) {
            'properties' => $this->propertiesData($propertyId),
            'tenants' => $this->tenantsData(),
            'contracts' => $this->contractsData($propertyId),
            'rent_charges' => $this->rentChargesData($from, $to, $propertyId),
            'rent_payments' => $this->rentPaymentsData($from, $to, $propertyId),
            'utility_meters' => $this->utilityMetersData($propertyId, $utilityType),
            'meter_readings' => $this->meterReadingsData($from, $to, $propertyId, $utilityType),
            'utility_bills' => $this->utilityBillsData($from, $to, $propertyId, $utilityType),
            'utility_payments' => $this->utilityPaymentsData($from, $to, $propertyId, $utilityType),
            'expense_categories' => $this->expenseCategoriesData(),
            'expenses' => $this->expensesData($from, $to, $propertyId, $categoryId),
            'financial_summary' => $this->financialSummaryData($from, $to, $propertyId),
            default => $this->propertiesData($propertyId),
        };
    }

    /**
     * @return array{title: string, headers: array<int, string>, rows: array<int, array<int, string>>}
     */
    private function propertiesData(?int $propertyId): array
    {
        $properties = Property::query()
            ->withCount('units')
            ->when($propertyId !== null, fn (Builder $query) => $query->whereKey($propertyId))
            ->orderBy('name')
            ->get();

        return [
            'title' => __('exports.datasets.properties'),
            'headers' => [
                __('exports.columns.id'),
                __('exports.columns.name'),
                __('exports.columns.type'),
                __('exports.columns.address'),
                __('exports.columns.city'),
                __('exports.columns.postal_code'),
                __('exports.columns.units'),
                __('exports.columns.archived'),
            ],
            'rows' => $properties->map(fn (Property $property): array => [
                (string) $property->id,
                $property->name,
                $property->type->label(),
                $property->address,
                $property->city,
                $property->postal_code ?? '',
                (string) $property->units_count,
                $this->yesNo($property->isArchived()),
            ])->all(),
        ];
    }

    /**
     * @return array{title: string, headers: array<int, string>, rows: array<int, array<int, string>>}
     */
    private function tenantsData(): array
    {
        $tenants = Tenant::query()->orderBy('full_name')->get();

        return [
            'title' => __('exports.datasets.tenants'),
            'headers' => [
                __('exports.columns.id'),
                __('exports.columns.full_name'),
                __('exports.columns.phone'),
                __('exports.columns.email'),
                __('exports.columns.national_id'),
                __('exports.columns.contact_address'),
                __('exports.columns.archived'),
            ],
            'rows' => $tenants->map(fn (Tenant $tenant): array => [
                (string) $tenant->id,
                $tenant->full_name,
                $tenant->phone,
                $tenant->email ?? '',
                $tenant->national_id ?? '',
                $tenant->contact_address ?? '',
                $this->yesNo($tenant->isArchived()),
            ])->all(),
        ];
    }

    /**
     * @return array{title: string, headers: array<int, string>, rows: array<int, array<int, string>>}
     */
    private function contractsData(?int $propertyId): array
    {
        $contracts = RentalContract::query()
            ->with(['unit.property', 'tenant'])
            ->when($propertyId !== null, fn (Builder $query) => $query
                ->whereHas('unit', fn (Builder $query) => $query->where('property_id', $propertyId)))
            ->orderByDesc('start_date')
            ->get();

        return [
            'title' => __('exports.datasets.contracts'),
            'headers' => [
                __('exports.columns.id'),
                __('exports.columns.property'),
                __('exports.columns.unit'),
                __('exports.columns.tenant'),
                __('exports.columns.start_date'),
                __('exports.columns.end_date'),
                __('exports.columns.monthly_rent'),
                __('exports.columns.deposit'),
                __('exports.columns.due_day'),
                __('exports.columns.status'),
            ],
            'rows' => $contracts->map(fn (RentalContract $contract): array => [
                (string) $contract->id,
                $contract->unit->property->name,
                $contract->unit->name,
                $contract->tenant->full_name,
                $this->date($contract->start_date),
                $this->date($contract->end_date),
                $this->amount($contract->monthly_rent_centimes),
                $this->amount($contract->deposit_centimes),
                (string) $contract->due_day,
                $contract->status->label(),
            ])->all(),
        ];
    }

    /**
     * @return array{title: string, headers: array<int, string>, rows: array<int, array<int, string>>}
     */
    private function rentChargesData(?CarbonInterface $from, ?CarbonInterface $to, ?int $propertyId): array
    {
        $charges = RentCharge::query()
            ->with(['contract.unit.property', 'contract.tenant', 'validPayments'])
            ->when($propertyId !== null, fn (Builder $query) => $query
                ->whereHas('contract.unit', fn (Builder $query) => $query
                    ->where('property_id', $propertyId)))
            ->tap(fn (Builder $query) => $this->applyDateRange($query, 'billing_month', $from, $to))
            ->orderByDesc('billing_month')
            ->orderByDesc('id')
            ->get();

        return [
            'title' => __('exports.datasets.rent_charges'),
            'headers' => [
                __('exports.columns.id'),
                __('exports.columns.property'),
                __('exports.columns.unit'),
                __('exports.columns.tenant'),
                __('exports.columns.billing_month'),
                __('exports.columns.due_date'),
                __('exports.columns.expected'),
                __('exports.columns.paid'),
                __('exports.columns.balance'),
                __('exports.columns.status'),
            ],
            'rows' => $charges->map(function (RentCharge $charge): array {
                $paid = (int) $charge->validPayments->sum('amount_centimes');

                return [
                    (string) $charge->id,
                    $charge->contract->unit->property->name,
                    $charge->contract->unit->name,
                    $charge->contract->tenant->full_name,
                    $this->month($charge->billing_month),
                    $this->date($charge->due_date),
                    $this->amount($charge->expected_amount_centimes),
                    $this->amount($paid),
                    $this->amount(max(0, $charge->expected_amount_centimes - $paid)),
                    $charge->resolveStatus($paid)->label(),
                ];
            })->all(),
        ];
    }

    /**
     * @return array{title: string, headers: array<int, string>, rows: array<int, array<int, string>>}
     */
    private function rentPaymentsData(?CarbonInterface $from, ?CarbonInterface $to, ?int $propertyId): array
    {
        $payments = RentPayment::query()
            ->with(['charge.contract.unit.property', 'charge.contract.tenant'])
            ->when($propertyId !== null, fn (Builder $query) => $query
                ->whereHas('charge.contract.unit', fn (Builder $query) => $query
                    ->where('property_id', $propertyId)))
            ->tap(fn (Builder $query) => $this->applyDateRange($query, 'payment_date', $from, $to))
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->get();

        return [
            'title' => __('exports.datasets.rent_payments'),
            'headers' => [
                __('exports.columns.id'),
                __('exports.columns.property'),
                __('exports.columns.unit'),
                __('exports.columns.tenant'),
                __('exports.columns.billing_month'),
                __('exports.columns.payment_date'),
                __('exports.columns.amount'),
                __('exports.columns.payment_method'),
                __('exports.columns.reference'),
                __('exports.columns.status'),
            ],
            'rows' => $payments->map(fn (RentPayment $payment): array => [
                (string) $payment->id,
                $payment->charge->contract->unit->property->name,
                $payment->charge->contract->unit->name,
                $payment->charge->contract->tenant->full_name,
                $this->month($payment->charge->billing_month),
                $this->date($payment->payment_date),
                $this->amount($payment->amount_centimes),
                $payment->payment_method->label(),
                $payment->reference ?? '',
                $payment->status->label(),
            ])->all(),
        ];
    }

    /**
     * @return array{title: string, headers: array<int, string>, rows: array<int, array<int, string>>}
     */
    private function utilityMetersData(?int $propertyId, ?UtilityType $utilityType): array
    {
        $meters = UtilityMeter::query()
            ->with(['property', 'unit.property'])
            ->when($propertyId !== null, fn (Builder $query) => $query
                ->where(function (Builder $query) use ($propertyId): void {
                    $query->where('property_id', $propertyId)
                        ->orWhereHas('unit', fn (Builder $query) => $query
                            ->where('property_id', $propertyId));
                }))
            ->when($utilityType !== null, fn (Builder $query) => $query->where('utility_type', $utilityType))
            ->orderBy('utility_type')
            ->orderBy('identifier')
            ->get();

        return [
            'title' => __('exports.datasets.utility_meters'),
            'headers' => [
                __('exports.columns.id'),
                __('exports.columns.utility_type'),
                __('exports.columns.identifier'),
                __('exports.columns.property'),
                __('exports.columns.unit'),
                __('exports.columns.status'),
            ],
            'rows' => $meters->map(function (UtilityMeter $meter): array {
                $propertyName = $meter->property_id !== null
                    ? $meter->property->name
                    : ($meter->unit_id !== null ? $meter->unit->property->name : '');
                $unitName = $meter->unit_id !== null ? $meter->unit->name : '';

                return [
                    (string) $meter->id,
                    $meter->utility_type->label(),
                    $meter->identifier,
                    $propertyName,
                    $unitName,
                    $meter->status->label(),
                ];
            })->all(),
        ];
    }

    /**
     * @return array{title: string, headers: array<int, string>, rows: array<int, array<int, string>>}
     */
    private function meterReadingsData(
        ?CarbonInterface $from,
        ?CarbonInterface $to,
        ?int $propertyId,
        ?UtilityType $utilityType,
    ): array {
        $readings = MeterReading::query()
            ->with(['meter.property', 'meter.unit.property'])
            ->when($propertyId !== null, fn (Builder $query) => $query
                ->whereHas('meter', fn (Builder $query) => $query
                    ->where(function (Builder $query) use ($propertyId): void {
                        $query->where('property_id', $propertyId)
                            ->orWhereHas('unit', fn (Builder $query) => $query
                                ->where('property_id', $propertyId));
                    })))
            ->when($utilityType !== null, fn (Builder $query) => $query
                ->whereHas('meter', fn (Builder $query) => $query
                    ->where('utility_type', $utilityType)))
            ->tap(fn (Builder $query) => $this->applyDateRange($query, 'reading_date', $from, $to))
            ->orderBy('utility_meter_id')
            ->orderBy('reading_date')
            ->orderBy('id')
            ->get();

        $previous = [];

        return [
            'title' => __('exports.datasets.meter_readings'),
            'headers' => [
                __('exports.columns.id'),
                __('exports.columns.utility_type'),
                __('exports.columns.identifier'),
                __('exports.columns.property'),
                __('exports.columns.reading_date'),
                __('exports.columns.previous_value'),
                __('exports.columns.reading_value'),
                __('exports.columns.consumption'),
            ],
            'rows' => $readings->map(function (MeterReading $reading) use (&$previous): array {
                $meter = $reading->meter;
                $propertyName = $meter->property_id !== null
                    ? $meter->property->name
                    : ($meter->unit_id !== null ? $meter->unit->property->name : '');
                $previousValue = $previous[$reading->utility_meter_id] ?? null;
                $consumption = $previousValue !== null
                    ? max(0, round($reading->reading_value - $previousValue, 3))
                    : null;
                $previous[$reading->utility_meter_id] = $reading->reading_value;

                return [
                    (string) $reading->id,
                    $meter->utility_type->label(),
                    $meter->identifier,
                    $propertyName,
                    $this->date($reading->reading_date),
                    $previousValue !== null ? Quantity::format($previousValue) : '',
                    Quantity::format($reading->reading_value),
                    $consumption !== null ? Quantity::format($consumption) : '',
                ];
            })->all(),
        ];
    }

    /**
     * @return array{title: string, headers: array<int, string>, rows: array<int, array<int, string>>}
     */
    private function utilityBillsData(
        ?CarbonInterface $from,
        ?CarbonInterface $to,
        ?int $propertyId,
        ?UtilityType $utilityType,
    ): array {
        $bills = UtilityBill::query()
            ->with(['property', 'unit.property', 'validPayments'])
            ->when($propertyId !== null, fn (Builder $query) => $query->forProperty($propertyId))
            ->when($utilityType !== null, fn (Builder $query) => $query->forType($utilityType))
            ->when($from !== null || $to !== null, fn (Builder $query) => $query
                ->issuedBetween(
                    $from ?? CarbonImmutable::parse('2000-01-01'),
                    $to ?? CarbonImmutable::now()->endOfYear(),
                ))
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->get();

        return [
            'title' => __('exports.datasets.utility_bills'),
            'headers' => [
                __('exports.columns.id'),
                __('exports.columns.utility_type'),
                __('exports.columns.invoice_number'),
                __('exports.columns.property'),
                __('exports.columns.unit'),
                __('exports.columns.period_start'),
                __('exports.columns.period_end'),
                __('exports.columns.issue_date'),
                __('exports.columns.due_date'),
                __('exports.columns.consumption'),
                __('exports.columns.amount'),
                __('exports.columns.fees'),
                __('exports.columns.paid'),
                __('exports.columns.balance'),
                __('exports.columns.status'),
            ],
            'rows' => $bills->map(function (UtilityBill $bill): array {
                $propertyName = $bill->property_id !== null
                    ? $bill->property->name
                    : ($bill->unit_id !== null ? $bill->unit->property->name : '');
                $unitName = $bill->unit_id !== null ? $bill->unit->name : '';
                $paid = (int) $bill->validPayments->sum('amount_centimes');
                $balance = $bill->amount_centimes !== null
                    ? max(0, $bill->amount_centimes - $paid)
                    : null;

                return [
                    (string) $bill->id,
                    $bill->utility_type->label(),
                    $bill->invoice_number ?? '',
                    $propertyName,
                    $unitName,
                    $this->date($bill->period_start),
                    $this->date($bill->period_end),
                    $this->date($bill->issue_date),
                    $this->date($bill->due_date),
                    $bill->consumption !== null ? Quantity::format($bill->consumption) : '',
                    $this->amount($bill->amount_centimes),
                    $this->amount($bill->fees_centimes),
                    $this->amount($paid),
                    $this->amount($balance),
                    $bill->resolveStatus($paid)->label(),
                ];
            })->all(),
        ];
    }

    /**
     * @return array{title: string, headers: array<int, string>, rows: array<int, array<int, string>>}
     */
    private function utilityPaymentsData(
        ?CarbonInterface $from,
        ?CarbonInterface $to,
        ?int $propertyId,
        ?UtilityType $utilityType,
    ): array {
        $payments = UtilityPayment::query()
            ->with(['bill.property', 'bill.unit.property'])
            ->when($propertyId !== null, fn (Builder $query) => $query
                ->whereHas('bill', fn (Builder $query) => $query->forProperty($propertyId)))
            ->when($utilityType !== null, fn (Builder $query) => $query
                ->whereHas('bill', fn (Builder $query) => $query->forType($utilityType)))
            ->tap(fn (Builder $query) => $this->applyDateRange($query, 'payment_date', $from, $to))
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->get();

        return [
            'title' => __('exports.datasets.utility_payments'),
            'headers' => [
                __('exports.columns.id'),
                __('exports.columns.invoice_number'),
                __('exports.columns.utility_type'),
                __('exports.columns.property'),
                __('exports.columns.payment_date'),
                __('exports.columns.amount'),
                __('exports.columns.payment_method'),
                __('exports.columns.reference'),
                __('exports.columns.status'),
            ],
            'rows' => $payments->map(function (UtilityPayment $payment): array {
                $bill = $payment->bill;
                $propertyName = $bill->property_id !== null
                    ? $bill->property->name
                    : ($bill->unit_id !== null ? $bill->unit->property->name : '');

                return [
                    (string) $payment->id,
                    $bill->invoice_number ?? '',
                    $bill->utility_type->label(),
                    $propertyName,
                    $this->date($payment->payment_date),
                    $this->amount($payment->amount_centimes),
                    $payment->payment_method->label(),
                    $payment->reference ?? '',
                    $payment->status->label(),
                ];
            })->all(),
        ];
    }

    /**
     * @return array{title: string, headers: array<int, string>, rows: array<int, array<int, string>>}
     */
    private function expenseCategoriesData(): array
    {
        $categories = ExpenseCategory::query()
            ->withCount('expenses')
            ->orderBy('name')
            ->get();

        return [
            'title' => __('exports.datasets.expense_categories'),
            'headers' => [
                __('exports.columns.id'),
                __('exports.columns.name'),
                __('exports.columns.description_label'),
                __('exports.columns.expense_count'),
                __('exports.columns.archived'),
            ],
            'rows' => $categories->map(fn (ExpenseCategory $category): array => [
                (string) $category->id,
                $category->name,
                $category->description ?? '',
                (string) $category->expenses_count,
                $this->yesNo($category->isArchived()),
            ])->all(),
        ];
    }

    /**
     * @return array{title: string, headers: array<int, string>, rows: array<int, array<int, string>>}
     */
    private function expensesData(
        ?CarbonInterface $from,
        ?CarbonInterface $to,
        ?int $propertyId,
        ?int $categoryId,
    ): array {
        $expenses = Expense::query()
            ->with(['category', 'property', 'unit.property'])
            ->when($propertyId !== null, fn (Builder $query) => $query->forProperty($propertyId))
            ->when($categoryId !== null, fn (Builder $query) => $query
                ->where('expense_category_id', $categoryId))
            ->tap(fn (Builder $query) => $this->applyDateRange($query, 'expense_date', $from, $to))
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->get();

        return [
            'title' => __('exports.datasets.expenses'),
            'headers' => [
                __('exports.columns.id'),
                __('exports.columns.expense_date'),
                __('exports.columns.description_label'),
                __('exports.columns.category'),
                __('exports.columns.property'),
                __('exports.columns.unit'),
                __('exports.columns.amount'),
                __('exports.columns.paid'),
                __('exports.columns.payment_date'),
                __('exports.columns.payment_method'),
                __('exports.columns.reference'),
            ],
            'rows' => $expenses->map(function (Expense $expense): array {
                $categoryName = $expense->expense_category_id !== null
                    ? $expense->category->name
                    : __('exports.uncategorized');
                $propertyName = $expense->property_id !== null
                    ? $expense->property->name
                    : ($expense->unit_id !== null ? $expense->unit->property->name : __('exports.portfolio_wide'));
                $unitName = $expense->unit_id !== null ? $expense->unit->name : '';

                return [
                    (string) $expense->id,
                    $this->date($expense->expense_date),
                    $expense->description,
                    $categoryName,
                    $propertyName,
                    $unitName,
                    $this->amount($expense->amount_centimes),
                    $this->yesNo($expense->is_paid),
                    $this->date($expense->payment_date),
                    $expense->payment_method?->label() ?? '',
                    $expense->payment_reference ?? '',
                ];
            })->all(),
        ];
    }

    /**
     * @return array{title: string, headers: array<int, string>, rows: array<int, array<int, string>>}
     */
    private function financialSummaryData(?CarbonInterface $from, ?CarbonInterface $to, ?int $propertyId): array
    {
        $period = $this->period($from, $to);
        $series = $this->reports->monthlySeries($period->start, $period->end, $propertyId);

        return [
            'title' => __('exports.datasets.financial_summary'),
            'headers' => [
                __('exports.columns.billing_month'),
                __('exports.columns.expected_rent'),
                __('exports.columns.collected_rent'),
                __('exports.columns.electricity_payments'),
                __('exports.columns.water_payments'),
                __('exports.columns.expenses_paid'),
                __('exports.columns.net_cash_flow'),
            ],
            'rows' => array_map(fn (array $row): array => [
                $row['label'],
                $this->amount($row['expected_rent']),
                $this->amount($row['collected_rent']),
                $this->amount($row['electricity_payments']),
                $this->amount($row['water_payments']),
                $this->amount($row['expenses_paid']),
                $this->amount($row['net_cash_flow']),
            ], $series),
        ];
    }

    private function pdfPortfolio(PdfDocument $pdf, ReportPeriod $period, ?int $propertyId): void
    {
        $kpis = $this->reports->kpis($period, $propertyId);
        $series = $this->reports->monthlySeries($period->start, $period->end, $propertyId);

        $pdf->paragraph(__('exports.pdf.portfolio_intro'));
        $pdf->heading(__('exports.pdf.kpis'));
        $pdf->table(
            [__('exports.columns.indicator'), __('exports.columns.value')],
            [
                [__('exports.columns.total_properties'), (string) $kpis['total_properties']],
                [__('exports.columns.occupied_units'), (string) $kpis['occupied_units']],
                [__('exports.columns.vacant_units'), (string) $kpis['vacant_units']],
                [__('exports.columns.active_contracts'), (string) $kpis['active_contracts']],
                [__('exports.columns.expected_rent').' · '.__('exports.basis_obligation'), $this->amount($kpis['expected_rent'])],
                [__('exports.columns.collected_rent').' · '.__('exports.basis_cash'), $this->amount($kpis['collected_rent'])],
                [__('exports.columns.outstanding_rent'), $this->amount($kpis['outstanding_rent'])],
                [__('exports.columns.electricity_payments'), $this->amount($kpis['electricity_payments'])],
                [__('exports.columns.water_payments'), $this->amount($kpis['water_payments'])],
                [__('exports.columns.expenses_paid'), $this->amount($kpis['expenses_paid'])],
                [__('exports.columns.net_cash_flow'), $this->amount($kpis['net_cash_flow'])],
                [__('exports.columns.collection_rate'), number_format($kpis['collection_rate'], 1, ',', ' ').' %'],
                [__('exports.columns.unknown_expenses'), (string) $kpis['unknown_expenses']],
            ],
            ['left', 'right'],
        );

        $pdf->heading(__('exports.pdf.monthly_detail'));
        $pdf->table(
            [
                __('exports.columns.billing_month'),
                __('exports.columns.expected_rent'),
                __('exports.columns.collected_rent'),
                __('exports.columns.electricity_payments'),
                __('exports.columns.water_payments'),
                __('exports.columns.expenses_paid'),
                __('exports.columns.net_cash_flow'),
            ],
            array_map(fn (array $row): array => [
                $row['label'],
                $this->amount($row['expected_rent']),
                $this->amount($row['collected_rent']),
                $this->amount($row['electricity_payments']),
                $this->amount($row['water_payments']),
                $this->amount($row['expenses_paid']),
                $this->amount($row['net_cash_flow']),
            ], $series),
            ['left', 'right', 'right', 'right', 'right', 'right', 'right'],
        );
    }

    private function pdfAnnual(PdfDocument $pdf, ReportPeriod $period, ?int $propertyId): void
    {
        $annual = $this->reports->annualReport($period->start->year, $propertyId);

        $pdf->paragraph(__('exports.pdf.annual_intro', ['year' => $annual['year']]));
        $pdf->table(
            [
                __('exports.columns.billing_month'),
                __('exports.columns.expected_rent'),
                __('exports.columns.collected_rent'),
                __('exports.columns.electricity_payments'),
                __('exports.columns.water_payments'),
                __('exports.columns.expenses_paid'),
                __('exports.columns.net_cash_flow'),
            ],
            array_map(fn (array $row): array => [
                $row['label'],
                $this->amount($row['expected_rent']),
                $this->amount($row['collected_rent']),
                $this->amount($row['electricity_payments']),
                $this->amount($row['water_payments']),
                $this->amount($row['expenses_paid']),
                $this->amount($row['net_cash_flow']),
            ], $annual['months']),
            ['left', 'right', 'right', 'right', 'right', 'right', 'right'],
        );

        $pdf->heading(__('exports.pdf.year_end'));
        $pdf->table(
            [__('exports.columns.indicator'), __('exports.columns.value')],
            [
                [__('exports.columns.outstanding_rent'), $this->amount($annual['outstanding_rent'])],
                [__('exports.columns.outstanding_utility'), $this->amount($annual['outstanding_utility'])],
                [__('exports.columns.unknown_expenses'), (string) $annual['unknown_expenses']],
            ],
            ['left', 'right'],
        );
    }

    private function pdfProperty(PdfDocument $pdf, ReportPeriod $period, ?int $propertyId): void
    {
        $report = $this->reports->performanceReport($period, $propertyId);

        $pdf->paragraph(__('exports.pdf.property_intro'));
        $pdf->table(
            [
                __('exports.columns.property'),
                __('exports.columns.rent_charged'),
                __('exports.columns.collected_rent'),
                __('exports.columns.utility_payments'),
                __('exports.columns.expenses_paid'),
                __('exports.columns.net_cash_flow'),
                __('exports.columns.outstanding_rent'),
                __('exports.columns.outstanding_utility'),
                __('exports.columns.unknown_expenses'),
            ],
            array_map(fn (array $row): array => [
                $row['property'],
                $this->amount($row['rent_charged']),
                $this->amount($row['rent_collected']),
                $this->amount($row['utility_payments']),
                $this->amount($row['expenses_paid']),
                $this->amount($row['net_cash_flow']),
                $this->amount($row['outstanding_rent']),
                $this->amount($row['outstanding_utility']),
                (string) $row['unknown_expenses'],
            ], $report['rows']),
            ['left', 'right', 'right', 'right', 'right', 'right', 'right', 'right', 'right'],
        );

        $pdf->heading(__('exports.pdf.totals'));
        $pdf->table(
            [__('exports.columns.indicator'), __('exports.columns.value')],
            [
                [__('exports.columns.rent_charged'), $this->amount($report['totals']['rent_charged'])],
                [__('exports.columns.collected_rent'), $this->amount($report['totals']['rent_collected'])],
                [__('exports.columns.utility_payments'), $this->amount($report['totals']['utility_payments'])],
                [__('exports.columns.expenses_paid'), $this->amount($report['totals']['expenses_paid'])],
                [__('exports.columns.net_cash_flow'), $this->amount($report['totals']['net_cash_flow'])],
            ],
            ['left', 'right'],
        );
    }

    private function pdfTenantStatement(PdfDocument $pdf, ReportPeriod $period, ?int $tenantId): void
    {
        if ($tenantId === null) {
            $pdf->paragraph(__('exports.pdf.tenant_missing'));

            return;
        }

        $tenant = Tenant::query()->find($tenantId);

        if ($tenant === null) {
            $pdf->paragraph(__('exports.pdf.tenant_missing'));

            return;
        }

        $charges = RentCharge::query()
            ->whereHas('contract', fn (Builder $query) => $query->where('tenant_id', $tenantId))
            ->whereBetween('billing_month', [$period->start->toDateString(), $period->end->toDateString()])
            ->with(['contract.unit.property', 'validPayments'])
            ->orderBy('billing_month')
            ->get();

        $pdf->paragraph(__('exports.pdf.tenant_intro', ['name' => $tenant->full_name]));

        $rows = [];
        $expected = 0;
        $paidTotal = 0;

        foreach ($charges as $charge) {
            $paid = (int) $charge->validPayments->sum('amount_centimes');
            $balance = max(0, $charge->expected_amount_centimes - $paid);
            $expected += $charge->expected_amount_centimes;
            $paidTotal += $paid;

            $rows[] = [
                $charge->contract->unit->property->name.' · '.$charge->contract->unit->name,
                $this->month($charge->billing_month),
                $this->date($charge->due_date),
                $this->amount($charge->expected_amount_centimes),
                $this->amount($paid),
                $this->amount($balance),
                $charge->resolveStatus($paid)->label(),
            ];
        }

        $pdf->table(
            [
                __('exports.columns.property'),
                __('exports.columns.billing_month'),
                __('exports.columns.due_date'),
                __('exports.columns.expected'),
                __('exports.columns.paid'),
                __('exports.columns.balance'),
                __('exports.columns.status'),
            ],
            $rows,
            ['left', 'left', 'left', 'right', 'right', 'right', 'left'],
        );

        $pdf->heading(__('exports.pdf.totals'));
        $pdf->table(
            [__('exports.columns.indicator'), __('exports.columns.value')],
            [
                [__('exports.columns.expected'), $this->amount($expected)],
                [__('exports.columns.paid'), $this->amount($paidTotal)],
                [__('exports.columns.balance'), $this->amount(max(0, $expected - $paidTotal))],
            ],
            ['left', 'right'],
        );
    }

    private function pdfRentReceipt(PdfDocument $pdf, ?int $paymentId): void
    {
        if ($paymentId === null) {
            $pdf->paragraph(__('exports.pdf.payment_missing'));

            return;
        }

        $payment = RentPayment::query()
            ->with(['charge.contract.unit.property', 'charge.contract.tenant'])
            ->find($paymentId);

        if ($payment === null) {
            $pdf->paragraph(__('exports.pdf.payment_missing'));

            return;
        }

        $contract = $payment->charge->contract;
        $tenant = $contract->tenant;
        $property = $contract->unit->property;
        $owner = auth()->user();

        $pdf->paragraph(__('exports.pdf.receipt_intro'));
        $pdf->table(
            [__('exports.columns.indicator'), __('exports.columns.value')],
            [
                [__('exports.columns.receipt_number'), 'REC-'.str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT)],
                [__('exports.columns.payment_date'), $this->date($payment->payment_date)],
                [__('exports.columns.tenant'), $tenant->full_name],
                [__('exports.columns.property'), $property->name.' · '.$contract->unit->name],
                [__('exports.columns.billing_month'), $this->month($payment->charge->billing_month)],
                [__('exports.columns.amount'), $this->amount($payment->amount_centimes)],
                [__('exports.columns.payment_method'), $payment->payment_method->label()],
                [__('exports.columns.reference'), $payment->reference ?? ''],
                [__('exports.columns.owner'), $owner->name],
            ],
            ['left', 'right'],
        );
        $pdf->paragraph(__('exports.pdf.receipt_footer'));
    }

    private function pdfUtility(
        PdfDocument $pdf,
        ReportPeriod $period,
        ?int $propertyId,
        ?UtilityType $utilityType,
    ): void {
        $report = $this->reports->utilityReport($period, $propertyId, $utilityType);

        $pdf->paragraph(__('exports.pdf.utility_intro'));
        $pdf->table(
            [__('exports.columns.indicator'), __('exports.utility.electricity'), __('exports.utility.water')],
            [
                [__('exports.columns.invoice_count'), (string) ($report['invoice_counts']['electricity'] ?? 0), (string) ($report['invoice_counts']['water'] ?? 0)],
                [__('exports.columns.unknown_amounts'), (string) ($report['unknown_counts']['electricity'] ?? 0), (string) ($report['unknown_counts']['water'] ?? 0)],
                [__('exports.columns.amount').' · '.__('exports.basis_invoice'), $this->amount($report['invoices']['electricity'] ?? 0), $this->amount($report['invoices']['water'] ?? 0)],
                [__('exports.columns.payments').' · '.__('exports.basis_cash'), $this->amount($report['payments']['electricity'] ?? 0), $this->amount($report['payments']['water'] ?? 0)],
                [__('exports.columns.outstanding'), $this->amount($report['outstanding']['electricity'] ?? 0), $this->amount($report['outstanding']['water'] ?? 0)],
                [__('exports.columns.consumption'), Quantity::format($report['consumption']['electricity'] ?? 0).' kWh', Quantity::format($report['consumption']['water'] ?? 0).' m³'],
            ],
            ['left', 'right', 'right'],
        );
    }

    private function pdfExpenses(
        PdfDocument $pdf,
        ReportPeriod $period,
        ?int $propertyId,
        ?int $categoryId,
    ): void {
        $report = $this->reports->expenseReport($period, $propertyId, $categoryId);

        $pdf->paragraph(__('exports.pdf.expenses_intro'));
        $pdf->table(
            [__('exports.columns.indicator'), __('exports.columns.value')],
            [
                [__('exports.columns.known_total'), $this->amount($report['known_total'])],
                [__('exports.columns.paid_total'), $this->amount($report['paid_total'])],
                [__('exports.columns.unpaid_total'), $this->amount($report['unpaid_total'])],
                [__('exports.columns.paid_count'), (string) $report['paid_count']],
                [__('exports.columns.unpaid_count'), (string) $report['unpaid_count']],
                [__('exports.columns.unknown_count'), (string) $report['unknown_count']],
            ],
            ['left', 'right'],
        );

        $pdf->heading(__('exports.pdf.by_category'));
        $pdf->table(
            [__('exports.columns.category'), __('exports.columns.count'), __('exports.columns.amount')],
            array_map(fn (array $row): array => [
                (string) $row['label'],
                (string) ($row['count'] ?? 0),
                $this->amount($row['known'] ?? 0),
            ], $report['by_category']),
            ['left', 'right', 'right'],
        );
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     */
    private function applyDateRange(
        Builder $query,
        string $column,
        ?CarbonInterface $from,
        ?CarbonInterface $to,
    ): void {
        if ($from !== null) {
            $query->whereDate($column, '>=', $from->toDateString());
        }

        if ($to !== null) {
            $query->whereDate($column, '<=', $to->toDateString());
        }
    }

    private function period(?CarbonInterface $from, ?CarbonInterface $to): ReportPeriod
    {
        return ReportPeriod::fromInputs(
            'custom',
            $from?->toDateString(),
            $to?->toDateString(),
        );
    }

    private function amount(int|float|null $centimes): string
    {
        if ($centimes === null) {
            return Money::formatCentimes(null);
        }

        return Money::formatCentimes((int) round($centimes));
    }

    private function date(?CarbonInterface $date): string
    {
        return $date?->translatedFormat('d/m/Y') ?? '';
    }

    private function month(CarbonInterface $date): string
    {
        return $date->translatedFormat('m/Y');
    }

    private function yesNo(bool $value): string
    {
        return $value ? __('exports.yes') : __('exports.no');
    }

    private function filename(string $key, string $extension): string
    {
        return 'landa-'.$key.'-'.now()->format('Ymd-Hi').'.'.$extension;
    }
}
