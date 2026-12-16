<?php

namespace App\Services\Exports;

use App\Enums\TenantPaymentStatus;
use App\Models\Bill;
use App\Models\BillAllocation;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\Tenant;
use App\Models\TenantPayment;
use App\Models\TenantPaymentComponent;
use App\Services\Reports\ReportPeriod;
use App\Services\Reports\ReportService;
use App\Support\Exports\CsvWriter;
use App\Support\Exports\PdfDocument;
use App\Support\Exports\XlsxWriter;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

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
            'payments' => __('exports.datasets.payments'),
            'payment_components' => __('exports.datasets.payment_components'),
            'bills' => __('exports.datasets.bills'),
            'bill_allocations' => __('exports.datasets.bill_allocations'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function reports(): array
    {
        return [
            'payments_report' => __('exports.reports.payments_report'),
            'bills_report' => __('exports.reports.bills_report'),
            'outstanding_report' => __('exports.reports.outstanding_report'),
            'tenant_statement' => __('exports.reports.tenant_statement'),
        ];
    }

    public function xlsx(string $dataset, ?CarbonInterface $from = null, ?CarbonInterface $to = null, ?int $propertyId = null): ExportDocument
    {
        $data = $this->datasetData($dataset, $from, $to, $propertyId);

        return new ExportDocument(
            $this->filename($dataset, 'xlsx'),
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            XlsxWriter::make($data['title'], $data['headers'], $data['rows']),
        );
    }

    public function csv(string $dataset, ?CarbonInterface $from = null, ?CarbonInterface $to = null, ?int $propertyId = null): ExportDocument
    {
        $data = $this->datasetData($dataset, $from, $to, $propertyId);

        return new ExportDocument(
            $this->filename($dataset, 'csv'),
            'text/csv; charset=UTF-8',
            CsvWriter::make($data['headers'], $data['rows']),
        );
    }

    public function pdf(string $report, ReportPeriod $period, ?int $propertyId = null, ?int $tenantId = null): ExportDocument
    {
        $document = new PdfDocument((string) __('exports.reports.'.$report), $period->label());

        if ($report === 'tenant_statement' && $tenantId !== null) {
            $statement = $this->reports->tenantStatement($tenantId);
            $document->paragraph(__('exports.pdf.tenant_intro', ['name' => (string) (Tenant::query()->whereKey($tenantId)->value('full_name') ?? '')]));
            $document->table(
                [__('exports.columns.payment_date'), __('exports.columns.amount'), __('exports.columns.breakdown')],
                $statement['payments']->map(fn (TenantPayment $payment): array => [
                    $payment->payment_date->translatedFormat('d/m/Y'),
                    $this->amount($payment->amount),
                    $payment->components->map(fn ($component): string => $component->kind->label())->implode(', '),
                ])->all(),
                ['left', 'right', 'left'],
            );
            $document->heading(__('exports.pdf.totals'));
            $document->table(
                [__('exports.columns.indicator'), __('exports.columns.value')],
                [
                    [__('exports.columns.payments'), $this->amount($statement['received'])],
                    [__('exports.columns.allocated'), $this->amount($statement['allocated'])],
                    [__('exports.columns.outstanding'), $this->amount($statement['outstanding'])],
                ],
                ['left', 'right'],
            );
        } else {
            $kpis = $this->reports->kpis($period, $propertyId);
            $rows = [
                [__('reports.payments_received'), $this->amount($kpis['payments_received'])],
                [__('reports.rent_income'), $this->amount($kpis['rent_income'])],
                [__('reports.included_water'), $this->amount($kpis['included_water'])],
                [__('reports.included_electricity'), $this->amount($kpis['included_electricity'])],
                [__('reports.included_other'), $this->amount($kpis['included_other'])],
                [__('reports.supplements'), $this->amount($kpis['supplements'])],
                [__('reports.unclassified'), $this->amount($kpis['unclassified_payments'])],
                [__('reports.bill_expenses'), $this->amount($kpis['bill_expenses'])],
                [__('reports.supplier_paid'), $this->amount($kpis['supplier_paid_expenses'])],
                [__('reports.supplier_unpaid'), $this->amount($kpis['supplier_unpaid_expenses'])],
                [__('reports.allocated_total'), $this->amount($kpis['allocated_total'])],
                [__('reports.outstanding'), $this->amount($kpis['outstanding'])],
                [__('reports.unknown_bills'), (string) $kpis['unknown_bills']],
            ];
            $document->paragraph(__('exports.pdf.summary_intro'));
            $document->table([__('exports.columns.indicator'), __('exports.columns.value')], $rows, ['left', 'right']);
        }

        return new ExportDocument($this->filename($report, 'pdf'), 'application/pdf', $document->output());
    }

    /**
     * @return array{title: string, headers: array<int, string>, rows: array<int, array<int, string>>}
     */
    private function datasetData(string $dataset, ?CarbonInterface $from, ?CarbonInterface $to, ?int $propertyId): array
    {
        return match ($dataset) {
            'properties' => $this->propertiesData($propertyId),
            'tenants' => $this->tenantsData(),
            'contracts' => $this->contractsData($propertyId),
            'payments' => $this->paymentsData($from, $to, $propertyId),
            'payment_components' => $this->componentsData($from, $to, $propertyId),
            'bills' => $this->billsData($from, $to, $propertyId),
            'bill_allocations' => $this->allocationsData($propertyId),
            default => $this->propertiesData($propertyId),
        };
    }

    /**
     * @return array{title: string, headers: array<int, string>, rows: array<int, array<int, string>>}
     */
    private function propertiesData(?int $propertyId): array
    {
        $properties = Property::query()
            ->when($propertyId !== null, fn (Builder $query) => $query->whereKey($propertyId))
            ->orderBy('name')->get();

        return [
            'title' => __('exports.datasets.properties'),
            'headers' => [__('exports.columns.id'), __('exports.columns.name'), __('exports.columns.type'), __('exports.columns.address'), __('exports.columns.city')],
            'rows' => $properties->map(fn (Property $property): array => [
                (string) $property->id, $property->name, $property->type->label(), $property->address, $property->city,
            ])->all(),
        ];
    }

    /**
     * @return array{title: string, headers: array<int, string>, rows: array<int, array<int, string>>}
     */
    private function tenantsData(): array
    {
        return [
            'title' => __('exports.datasets.tenants'),
            'headers' => [__('exports.columns.id'), __('exports.columns.full_name'), __('exports.columns.phone'), __('exports.columns.email')],
            'rows' => Tenant::query()->orderBy('full_name')->get()->map(fn (Tenant $tenant): array => [
                (string) $tenant->id, $tenant->full_name, $tenant->phone, $tenant->email ?? '',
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
            ->orderByDesc('start_date')->get();

        return [
            'title' => __('exports.datasets.contracts'),
            'headers' => [__('exports.columns.id'), __('exports.columns.property'), __('exports.columns.unit'), __('exports.columns.tenant'), __('exports.columns.start_date'), __('exports.columns.monthly_rent')],
            'rows' => $contracts->map(fn (RentalContract $contract): array => [
                (string) $contract->id,
                $contract->unit->property->name,
                $contract->unit->name,
                $contract->tenant->full_name,
                $this->date($contract->start_date),
                $this->amount($contract->monthly_rent),
            ])->all(),
        ];
    }

    /**
     * @return array{title: string, headers: array<int, string>, rows: array<int, array<int, string>>}
     */
    private function paymentsData(?CarbonInterface $from, ?CarbonInterface $to, ?int $propertyId): array
    {
        $payments = TenantPayment::query()
            ->where('status', TenantPaymentStatus::Valid)
            ->with(['tenant', 'contract.unit.property'])
            ->when($propertyId !== null, fn (Builder $query) => $query
                ->whereHas('contract.unit', fn (Builder $query) => $query->where('property_id', $propertyId)))
            ->tap(fn (Builder $query) => $this->applyDateRange($query, 'payment_date', $from, $to))
            ->orderByDesc('payment_date')->get();

        return [
            'title' => __('exports.datasets.payments'),
            'headers' => [__('exports.columns.id'), __('exports.columns.tenant'), __('exports.columns.property'), __('exports.columns.payment_date'), __('exports.columns.amount'), __('exports.columns.payment_method'), __('exports.columns.reference')],
            'rows' => $payments->map(function (TenantPayment $payment): array {
                $property = $payment->rental_contract_id !== null
                    ? $payment->contract->unit->property->name
                    : '';

                return [
                    (string) $payment->id,
                    $payment->tenant->full_name,
                    $property,
                    $this->date($payment->payment_date),
                    $this->amount($payment->amount),
                    $payment->payment_method->label(),
                    $payment->reference ?? '',
                ];
            })->all(),
        ];
    }

    /**
     * @return array{title: string, headers: array<int, string>, rows: array<int, array<int, string>>}
     */
    private function componentsData(?CarbonInterface $from, ?CarbonInterface $to, ?int $propertyId): array
    {
        $components = TenantPaymentComponent::query()
            ->whereHas('tenantPayment', fn (Builder $query) => $query
                ->where('status', TenantPaymentStatus::Valid)
                ->when($propertyId !== null, fn (Builder $query) => $query
                    ->whereHas('contract.unit', fn (Builder $query) => $query->where('property_id', $propertyId)))
                ->tap(fn (Builder $query) => $this->applyDateRange($query, 'payment_date', $from, $to)))
            ->with('tenantPayment.tenant')->get();

        return [
            'title' => __('exports.datasets.payment_components'),
            'headers' => [__('exports.columns.tenant'), __('exports.columns.payment_date'), __('exports.columns.component_label'), __('exports.columns.component_kind'), __('exports.columns.included'), __('exports.columns.amount')],
            'rows' => $components->map(fn (TenantPaymentComponent $component): array => [
                $component->tenantPayment->tenant->full_name,
                $this->date($component->tenantPayment->payment_date),
                $component->label,
                $component->kind->label(),
                $component->included_in_total ? __('exports.yes') : __('exports.no'),
                $this->amount($component->amount),
            ])->all(),
        ];
    }

    /**
     * @return array{title: string, headers: array<int, string>, rows: array<int, array<int, string>>}
     */
    private function billsData(?CarbonInterface $from, ?CarbonInterface $to, ?int $propertyId): array
    {
        $bills = Bill::query()
            ->with(['category', 'property', 'unit.property', 'meter'])
            ->when($propertyId !== null, fn (Builder $query) => $query->forProperty($propertyId))
            ->when($from !== null, fn (Builder $query) => $query->where('billing_period', '>=', $from->format('Y-m')))
            ->when($to !== null, fn (Builder $query) => $query->where('billing_period', '<=', $to->format('Y-m')))
            ->orderByDesc('billing_period')
            ->orderByDesc('id')
            ->get();

        return [
            'title' => __('exports.datasets.bills'),
            'headers' => [
                __('exports.columns.id'),
                __('exports.columns.billing_period'),
                __('exports.columns.title_label'),
                __('exports.columns.category'),
                __('exports.columns.utility_type'),
                __('exports.columns.property'),
                __('exports.columns.meter'),
                __('exports.columns.supplier'),
                __('exports.columns.issue_date'),
                __('exports.columns.due_date'),
                __('exports.columns.amount'),
                __('exports.columns.allocated'),
                __('exports.columns.paid_to_supplier'),
                __('exports.columns.supplier_payment_date'),
                __('exports.columns.paid_before_ownership'),
                __('exports.columns.excluded_from_reports'),
            ],
            'rows' => $bills->map(function (Bill $bill): array {
                $category = $bill->bill_category_id !== null ? $bill->category->name : '';
                $property = $bill->property_id !== null
                    ? $bill->property->name
                    : ($bill->unit_id !== null ? $bill->unit->property->name : '');
                $meterIdentifier = $bill->meter()->value('identifier');
                $utilityType = $bill->category?->utility_type;

                return [
                    (string) $bill->id,
                    $bill->billingPeriodLabel(),
                    $bill->title,
                    $category,
                    $utilityType?->label() ?? '',
                    $property,
                    $meterIdentifier ?? '',
                    $bill->supplier ?? '',
                    $this->date($bill->issue_date),
                    $this->date($bill->due_date),
                    $this->amount($bill->amount),
                    $this->amount((int) $bill->allocations->sum('amount')),
                    $bill->paid_to_supplier ? __('exports.yes') : __('exports.no'),
                    $this->date($bill->supplier_payment_date),
                    $bill->paid_before_ownership ? __('exports.yes') : __('exports.no'),
                    $bill->excluded_from_reports ? __('exports.yes') : __('exports.no'),
                ];
            })->all(),
        ];
    }

    /**
     * @return array{title: string, headers: array<int, string>, rows: array<int, array<int, string>>}
     */
    private function allocationsData(?int $propertyId): array
    {
        $allocations = BillAllocation::query()
            ->with(['tenant', 'bill'])
            ->whereHas('bill', fn (Builder $query) => $query->counted())
            ->when($propertyId !== null, fn (Builder $query) => $query
                ->whereHas('bill', fn (Builder $query) => $query->forProperty($propertyId)))
            ->orderByDesc('id')->get();

        return [
            'title' => __('exports.datasets.bill_allocations'),
            'headers' => [__('exports.columns.id'), __('exports.columns.billing_period'), __('exports.columns.tenant'), __('exports.columns.title_label'), __('exports.columns.method'), __('exports.columns.amount'), __('exports.columns.paid'), __('exports.columns.balance')],
            'rows' => $allocations->map(fn (BillAllocation $allocation): array => [
                (string) $allocation->id,
                $allocation->bill->billingPeriodLabel(),
                $allocation->tenant->full_name,
                $allocation->bill->title,
                $allocation->method->label(),
                $this->amount($allocation->amount),
                $this->amount($allocation->paidAmount()),
                $this->amount($allocation->balance()),
            ])->all(),
        ];
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     */
    private function applyDateRange(Builder $query, string $column, ?CarbonInterface $from, ?CarbonInterface $to): void
    {
        if ($from !== null) {
            $query->whereDate($column, '>=', $from->toDateString());
        }

        if ($to !== null) {
            $query->whereDate($column, '<=', $to->toDateString());
        }
    }

    private function amount(?int $centimes): string
    {
        return Money::formatCentimes($centimes);
    }

    private function date(?CarbonInterface $date): string
    {
        return $date?->translatedFormat('d/m/Y') ?? '';
    }

    private function filename(string $key, string $extension): string
    {
        return 'landa-'.$key.'-'.now()->format('Ymd-Hi').'.'.$extension;
    }
}
