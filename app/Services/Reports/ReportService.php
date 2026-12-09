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
        $water = (int) $components->where('kind', PaymentComponentKind::Water)->sum('amount');
        $electricity = (int) $components->where('kind', PaymentComponentKind::Electricity)->sum('amount');
        $otherIncluded = (int) $components
            ->where('included_in_total', true)
            ->whereNotIn('kind', [PaymentComponentKind::Rent, PaymentComponentKind::Water, PaymentComponentKind::Electricity])
            ->sum('amount');
        $billExpenses = (int) $bills->whereNotNull('amount')->sum('amount');

        $properties = Property::query()->active()
            ->when($propertyId !== null, fn (Builder $query) => $query->whereKey($propertyId));

        $units = Unit::query()
            ->whereHas('property', fn (Builder $query) => $query->active())
            ->when($propertyId !== null, fn (Builder $query) => $query->where('property_id', $propertyId));

        $contracts = RentalContract::query()->active()
            ->when($propertyId !== null, fn (Builder $query) => $query
                ->whereHas('unit', fn (Builder $query) => $query->where('property_id', $propertyId)));

        $allocations = BillAllocation::query()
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
            'unclassified_payments' => (int) $payments->filter(fn (TenantPayment $payment): bool => $payment->components->isEmpty())->sum('amount'),
            'bill_expenses' => $billExpenses,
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

            $date = $bill->issue_date ?? $bill->due_date ?? $bill->created_at;
            $key = $date?->format('Y-m');

            if ($key !== null) {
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
                ->when($propertyId !== null, fn (Builder $query) => $query->forProperty($propertyId))
                ->orderByDesc('issue_date')
                ->limit(5)
                ->get(),
            'outstanding_allocations' => BillAllocation::query()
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
            ->where(function (Builder $query) use ($start, $end): void {
                $query->whereBetween('issue_date', [$start->toDateString(), $end->toDateString()])
                    ->orWhere(function (Builder $query) use ($start, $end): void {
                        $query->whereNull('issue_date')
                            ->whereBetween('due_date', [$start->toDateString(), $end->toDateString()]);
                    });
            })
            ->when($propertyId !== null, fn (Builder $query) => $query->forProperty($propertyId))
            ->get();
    }
}
