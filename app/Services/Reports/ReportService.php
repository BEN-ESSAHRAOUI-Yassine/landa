<?php

namespace App\Services\Reports;

use App\Enums\PaymentComponentKind;
use App\Enums\UnitStatus;
use App\Models\Bill;
use App\Models\BillAllocation;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\TenantPayment;
use App\Models\TenantPaymentComponent;
use App\Models\Unit;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Centralized financial reporting for the flexible model.
 *
 * Tenant payments are real money. Payment components classify that money.
 * Bills are supplier expenses. Allocations are explicit tenant charges.
 * The three concepts are never mixed or double-counted.
 */
class ReportService
{
    /**
     * @return array<string, int>
     */
    public function kpis(ReportPeriod $period, ?int $propertyId = null): array
    {
        $payments = $this->paymentsQuery($period, $propertyId);
        $components = $this->componentsQuery($period, $propertyId);
        $bills = $this->billsQuery($period, $propertyId);

        $paymentsReceived = (int) $payments->sum('amount');
        $rentIncome = (int) $components->where('kind', PaymentComponentKind::Rent)->sum('amount');
        $water = (int) $components
            ->where('kind', PaymentComponentKind::Water)
            ->where('included_in_total', true)
            ->sum('amount');
        $electricity = (int) $components
            ->where('kind', PaymentComponentKind::Electricity)
            ->where('included_in_total', true)
            ->sum('amount');
        $supplements = (int) $components
            ->where('included_in_total', false)
            ->sum('amount');
        $otherIncluded = (int) $components
            ->where('included_in_total', true)
            ->whereNotIn('kind', [PaymentComponentKind::Rent, PaymentComponentKind::Water, PaymentComponentKind::Electricity])
            ->sum('amount');
        $billExpenses = (int) $bills->whereNotNull('amount')->sum('amount');
        $supplierPaid = (int) $bills
            ->whereNotNull('amount')
            ->where('paid_to_supplier', true)
            ->sum('amount');
        $supplierUnpaid = $billExpenses - $supplierPaid;

        $properties = Property::query()->active()
            ->when($propertyId !== null, fn (Builder $query) => $query->whereKey($propertyId));

        $units = Unit::query()
            ->whereHas('property', fn (Builder $query) => $query->active())
            ->when($propertyId !== null, fn (Builder $query) => $query->where('property_id', $propertyId));

        $contracts = RentalContract::query()->active()
            ->when($propertyId !== null, fn (Builder $query) => $query
                ->whereHas('unit', fn (Builder $query) => $query->where('property_id', $propertyId)));

        $allocations = BillAllocation::query()
            ->whereHas('bill', fn (Builder $query) => $query->counted())
            ->when($propertyId !== null, fn (Builder $query) => $query
                ->whereHas('bill', fn (Builder $query) => $query->forProperty($propertyId)))
            ->get();

        $outstanding = $allocations->sum(fn (BillAllocation $allocation): int => $allocation->balance());

        return [
            'total_properties' => (clone $properties)->count(),
            'occupied_units' => (clone $units)->where('status', UnitStatus::Occupied)->count(),
            'vacant_units' => (clone $units)->where('status', UnitStatus::Vacant)->count(),
            'active_contracts' => $contracts->count(),
            'payments_received' => $paymentsReceived,
            'rent_income' => $rentIncome,
            'included_water' => $water,
            'included_electricity' => $electricity,
            'included_other' => $otherIncluded,
            'supplements' => $supplements,
            'unclassified_payments' => (int) $payments->filter(fn (TenantPayment $payment): bool => $payment->components->isEmpty())->sum('amount'),
            'bill_expenses' => $billExpenses,
            'supplier_paid_expenses' => $supplierPaid,
            'supplier_unpaid_expenses' => $supplierUnpaid,
            'allocated_total' => (int) $allocations->sum('amount'),
            'outstanding' => (int) $outstanding,
            'unknown_bills' => $bills->whereNull('amount')->count(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function monthlySeries(CarbonInterface $start, CarbonInterface $end, ?int $propertyId = null): array
    {
        $start = CarbonImmutable::instance($start)->startOfMonth();
        $end = CarbonImmutable::instance($end)->endOfMonth();

        $payments = [];
        $bills = [];
        $rent = [];
        $components = $this->componentsQueryRange($start, $end, $propertyId);
        $rentByPayment = $components
            ->where('kind', PaymentComponentKind::Rent)
            ->groupBy('tenant_payment_id')
            ->map(fn ($group) => (int) $group->sum('amount'));

        $this->paymentsQueryRange($start, $end, $propertyId)->each(function (TenantPayment $payment) use (&$payments, &$rent, $rentByPayment): void {
            $key = $payment->payment_date->format('Y-m');
            $payments[$key] = ($payments[$key] ?? 0) + $payment->amount;
            $rent[$key] = ($rent[$key] ?? 0) + (int) ($rentByPayment[$payment->id] ?? 0);
        });

        $this->billsQueryRange($start, $end, $propertyId)->each(function (Bill $bill) use (&$bills): void {
            if ($bill->amount === null) {
                return;
            }

            $key = $bill->billing_period;

            if ($key !== '') {
                $bills[$key] = ($bills[$key] ?? 0) + $bill->amount;
            }
        });

        $rows = [];
        $cursor = $start;

        while ($cursor->lessThanOrEqualTo($end)) {
            $key = $cursor->format('Y-m');
            $rows[] = [
                'key' => $key,
                'label' => $cursor->translatedFormat('M Y'),
                'payments_received' => $payments[$key] ?? 0,
                'rent_income' => $rent[$key] ?? 0,
                'bill_expenses' => $bills[$key] ?? 0,
            ];
            $cursor = $cursor->addMonth();
        }

        return $rows;
    }

    /**
     * Billed amounts grouped by meter for the selected period.
     *
     * @return array<int, array{key: string, label: string, amount: int}>
     */
    public function billsByMeter(ReportPeriod $period, ?int $propertyId = null): array
    {
        return $this->billsQuery($period, $propertyId)
            ->whereNotNull('utility_meter_id')
            ->load('meter')
            ->groupBy(fn (Bill $bill): string => (string) (data_get($bill, 'meter.identifier') ?? '—'))
            ->map(fn (Collection $group, string $key): array => [
                'key' => $key,
                'label' => $key,
                'amount' => (int) $group->whereNotNull('amount')->sum('amount'),
            ])
            ->sortByDesc('amount')
            ->values()
            ->all();
    }

    /**
     * Real supplier payments grouped by their payment date.
     *
     * @return array<int, array{key: string, label: string, amount: int}>
     */
    public function supplierPaymentsByDate(ReportPeriod $period, ?int $propertyId = null): array
    {
        return Bill::query()
            ->active()
            ->counted()
            ->where('paid_to_supplier', true)
            ->whereNotNull('supplier_payment_date')
            ->whereBetween('supplier_payment_date', [$period->start->toDateString(), $period->end->toDateString()])
            ->when($propertyId !== null, fn (Builder $query) => $query->forProperty($propertyId))
            ->get()
            ->groupBy(fn (Bill $bill): string => $bill->supplier_payment_date->toDateString())
            ->sortKeys()
            ->map(fn (Collection $group, string $key): array => [
                'key' => $key,
                'label' => $group->first()->supplier_payment_date->translatedFormat('d M Y'),
                'amount' => (int) $group->whereNotNull('amount')->sum('amount'),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function recentLists(?int $propertyId = null): array
    {
        return [
            'payments' => TenantPayment::query()
                ->valid()
                ->when($propertyId !== null, fn (Builder $query) => $query
                    ->whereHas('contract.unit', fn (Builder $query) => $query->where('property_id', $propertyId)))
                ->with('tenant')
                ->orderByDesc('payment_date')
                ->limit(5)
                ->get(),
            'bills' => Bill::query()
                ->active()
                ->counted()
                ->when($propertyId !== null, fn (Builder $query) => $query->forProperty($propertyId))
                ->orderByDesc('billing_period')
                ->orderByDesc('id')
                ->limit(5)
                ->get(),
            'outstanding_allocations' => BillAllocation::query()
                ->whereHas('bill', fn (Builder $query) => $query->counted())
                ->when($propertyId !== null, fn (Builder $query) => $query
                    ->whereHas('bill', fn (Builder $query) => $query->forProperty($propertyId)))
                ->with(['tenant', 'bill'])
                ->get()
                ->filter(fn (BillAllocation $allocation): bool => $allocation->balance() > 0)
                ->take(5)
                ->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function tenantStatement(int $tenantId): array
    {
        $payments = TenantPayment::query()->valid()->forTenant($tenantId)->with('components')->orderByDesc('payment_date')->get();
        $allocations = BillAllocation::query()->where('tenant_id', $tenantId)->with('bill')->get();

        return [
            'payments' => $payments,
            'received' => (int) $payments->sum('amount'),
            'allocations' => $allocations,
            'allocated' => (int) $allocations->sum('amount'),
            'outstanding' => (int) $allocations->sum(fn (BillAllocation $allocation): int => $allocation->balance()),
        ];
    }

    /**
     * @return Collection<int, TenantPayment>
     */
    private function paymentsQuery(ReportPeriod $period, ?int $propertyId)
    {
        return $this->paymentsQueryRange($period->start, $period->end, $propertyId);
    }

    /**
     * @return Collection<int, TenantPayment>
     */
    private function paymentsQueryRange(CarbonInterface $start, CarbonInterface $end, ?int $propertyId)
    {
        return TenantPayment::query()
            ->valid()
            ->whereBetween('payment_date', [$start->toDateString(), $end->toDateString()])
            ->when($propertyId !== null, fn (Builder $query) => $query
                ->whereHas('contract.unit', fn (Builder $query) => $query->where('property_id', $propertyId)))
            ->with('components')
            ->get();
    }

    /**
     * @return Collection<int, TenantPaymentComponent>
     */
    private function componentsQuery(ReportPeriod $period, ?int $propertyId)
    {
        return $this->componentsQueryRange($period->start, $period->end, $propertyId);
    }

    /**
     * @return Collection<int, TenantPaymentComponent>
     */
    private function componentsQueryRange(CarbonInterface $start, CarbonInterface $end, ?int $propertyId)
    {
        return TenantPaymentComponent::query()
            ->whereHas('tenantPayment', fn (Builder $query) => $query
                ->valid()
                ->whereBetween('payment_date', [$start->toDateString(), $end->toDateString()])
                ->when($propertyId !== null, fn (Builder $query) => $query
                    ->whereHas('contract.unit', fn (Builder $query) => $query->where('property_id', $propertyId))))
            ->get();
    }

    /**
     * @return Collection<int, Bill>
     */
    private function billsQuery(ReportPeriod $period, ?int $propertyId)
    {
        return $this->billsQueryRange($period->start, $period->end, $propertyId);
    }

    /**
     * @return Collection<int, Bill>
     */
    private function billsQueryRange(CarbonInterface $start, CarbonInterface $end, ?int $propertyId)
    {
        return Bill::query()
            ->active()
            ->counted()
            ->whereBetween('billing_period', [$start->format('Y-m'), $end->format('Y-m')])
            ->when($propertyId !== null, fn (Builder $query) => $query->forProperty($propertyId))
            ->get();
    }
}
