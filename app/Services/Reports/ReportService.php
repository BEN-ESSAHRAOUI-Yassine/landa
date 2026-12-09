<?php

namespace App\Services\Reports;

use App\Enums\RentPaymentStatus;
use App\Enums\UnitStatus;
use App\Enums\UtilityPaymentStatus;
use App\Enums\UtilityType;
use App\Models\Document;
use App\Models\Expense;
use App\Models\MeterReading;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\RentCharge;
use App\Models\RentPayment;
use App\Models\Unit;
use App\Models\UtilityBill;
use App\Models\UtilityPayment;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Centralized, basis-aware financial calculations for the dashboard and
 * reports.
 *
 * Cash figures use payment dates and valid payments. Obligation figures use
 * charge billing months or utility bill issue dates. Unknown expense amounts
 * are counted separately and never included in monetary totals.
 */
class ReportService
{
    /**
     * @return array<string, int|float>
     */
    public function kpis(ReportPeriod $period, ?int $propertyId = null): array
    {
        $series = $this->monthlySeries($period->start, $period->end, $propertyId);

        $expected = (int) array_sum(array_column($series, 'expected_rent'));
        $collected = (int) array_sum(array_column($series, 'collected_rent'));
        $electricity = (int) array_sum(array_column($series, 'electricity_payments'));
        $water = (int) array_sum(array_column($series, 'water_payments'));
        $expenses = (int) array_sum(array_column($series, 'expenses_paid'));

        $properties = Property::query()
            ->active()
            ->when($propertyId !== null, fn (Builder $query) => $query->whereKey($propertyId));

        $units = Unit::query()
            ->whereHas('property', fn (Builder $query) => $query->active())
            ->when($propertyId !== null, fn (Builder $query) => $query->where('property_id', $propertyId));

        $contracts = RentalContract::query()
            ->active()
            ->when($propertyId !== null, fn (Builder $query) => $query
                ->whereHas('unit', fn (Builder $query) => $query->where('property_id', $propertyId)));

        $unknownExpenses = Expense::query()
            ->unknownAmount()
            ->whereBetween('expense_date', [$period->start->toDateString(), $period->end->toDateString()])
            ->when($propertyId !== null, fn (Builder $query) => $query->forProperty($propertyId))
            ->count();

        return [
            'total_properties' => (clone $properties)->count(),
            'occupied_units' => (clone $units)->where('status', UnitStatus::Occupied)->count(),
            'vacant_units' => (clone $units)->where('status', UnitStatus::Vacant)->count(),
            'active_contracts' => $contracts->count(),
            'expected_rent' => $expected,
            'collected_rent' => $collected,
            'outstanding_rent' => $this->rentOutstanding($period->end, $propertyId),
            'electricity_payments' => $electricity,
            'water_payments' => $water,
            'expenses_paid' => $expenses,
            'net_cash_flow' => $collected - $electricity - $water - $expenses,
            'unknown_expenses' => $unknownExpenses,
            'collection_rate' => $this->collectionRate($collected, $expected),
        ];
    }

    /**
     * Monthly cash and obligation series used by charts and the annual report.
     *
     * @return array<int, array{
     *     key: string,
     *     label: string,
     *     expected_rent: int,
     *     collected_rent: int,
     *     electricity_payments: int,
     *     water_payments: int,
     *     expenses_paid: int,
     *     net_cash_flow: int
     * }>
     */
    public function monthlySeries(CarbonInterface $start, CarbonInterface $end, ?int $propertyId = null): array
    {
        $start = CarbonImmutable::instance($start)->startOfMonth();
        $end = CarbonImmutable::instance($end)->endOfMonth();

        $expected = [];
        $collected = [];
        $electricity = [];
        $water = [];
        $expensesPaid = [];

        RentCharge::query()
            ->whereBetween('billing_month', [$start->toDateString(), $end->toDateString()])
            ->when($propertyId !== null, fn (Builder $query) => $query
                ->whereHas('contract.unit', fn (Builder $query) => $query
                    ->where('property_id', $propertyId)))
            ->get(['billing_month', 'expected_amount_centimes'])
            ->each(function (RentCharge $charge) use (&$expected): void {
                $key = $charge->billing_month->format('Y-m');
                $expected[$key] = ($expected[$key] ?? 0) + $charge->expected_amount_centimes;
            });

        RentPayment::query()
            ->where('status', RentPaymentStatus::Valid)
            ->whereBetween('payment_date', [$start->toDateString(), $end->toDateString()])
            ->when($propertyId !== null, fn (Builder $query) => $query
                ->whereHas('charge.contract.unit', fn (Builder $query) => $query
                    ->where('property_id', $propertyId)))
            ->get(['payment_date', 'amount_centimes'])
            ->each(function (RentPayment $payment) use (&$collected): void {
                $key = $payment->payment_date->format('Y-m');
                $collected[$key] = ($collected[$key] ?? 0) + $payment->amount_centimes;
            });

        UtilityPayment::query()
            ->where('status', UtilityPaymentStatus::Valid)
            ->whereBetween('payment_date', [$start->toDateString(), $end->toDateString()])
            ->when($propertyId !== null, fn (Builder $query) => $query
                ->whereHas('bill', fn (Builder $query) => $query->forProperty($propertyId)))
            ->with(['bill:id,utility_type'])
            ->get(['utility_bill_id', 'payment_date', 'amount_centimes'])
            ->each(function (UtilityPayment $payment) use (&$electricity, &$water): void {
                $key = $payment->payment_date->format('Y-m');
                $bucket = $payment->bill->utility_type === UtilityType::Water ? 'water' : 'electricity';

                if ($bucket === 'water') {
                    $water[$key] = ($water[$key] ?? 0) + $payment->amount_centimes;
                } else {
                    $electricity[$key] = ($electricity[$key] ?? 0) + $payment->amount_centimes;
                }
            });

        Expense::query()
            ->knownAmount()
            ->paid()
            ->whereNotNull('payment_date')
            ->whereBetween('payment_date', [$start->toDateString(), $end->toDateString()])
            ->when($propertyId !== null, fn (Builder $query) => $query->forProperty($propertyId))
            ->get(['payment_date', 'amount_centimes'])
            ->each(function (Expense $expense) use (&$expensesPaid): void {
                $key = CarbonImmutable::parse((string) $expense->payment_date)->format('Y-m');
                $expensesPaid[$key] = ($expensesPaid[$key] ?? 0) + (int) $expense->amount_centimes;
            });

        $rows = [];
        $cursor = $start;

        while ($cursor->lessThanOrEqualTo($end)) {
            $key = $cursor->format('Y-m');
            $collectedRent = $collected[$key] ?? 0;
            $electricityPayments = $electricity[$key] ?? 0;
            $waterPayments = $water[$key] ?? 0;
            $expenses = $expensesPaid[$key] ?? 0;

            $rows[] = [
                'key' => $key,
                'label' => $cursor->translatedFormat('M Y'),
                'expected_rent' => $expected[$key] ?? 0,
                'collected_rent' => $collectedRent,
                'electricity_payments' => $electricityPayments,
                'water_payments' => $waterPayments,
                'expenses_paid' => $expenses,
                'net_cash_flow' => $collectedRent - $electricityPayments - $waterPayments - $expenses,
            ];

            $cursor = $cursor->addMonth();
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    public function rentReport(ReportPeriod $period, ?int $propertyId = null): array
    {
        $charges = RentCharge::query()
            ->whereBetween('billing_month', [$period->start->toDateString(), $period->end->toDateString()])
            ->when($propertyId !== null, fn (Builder $query) => $query
                ->whereHas('contract.unit', fn (Builder $query) => $query
                    ->where('property_id', $propertyId)))
            ->with(['contract.unit.property', 'contract.tenant', 'validPayments'])
            ->get();

        $payments = RentPayment::query()
            ->where('status', RentPaymentStatus::Valid)
            ->whereBetween('payment_date', [$period->start->toDateString(), $period->end->toDateString()])
            ->when($propertyId !== null, fn (Builder $query) => $query
                ->whereHas('charge.contract.unit', fn (Builder $query) => $query
                    ->where('property_id', $propertyId)))
            ->with(['charge.contract.unit.property', 'charge.contract.tenant'])
            ->get();

        $expected = (int) $charges->sum('expected_amount_centimes');
        $collected = (int) $payments->sum('amount_centimes');

        $balances = $charges->mapWithKeys(fn (RentCharge $charge): array => [
            $charge->id => max(0, $charge->expected_amount_centimes - (int) $charge->validPayments->sum('amount_centimes')),
        ]);

        $overdue = (int) $charges
            ->filter(fn (RentCharge $charge): bool => $charge->due_date->isBefore(today())
                && ($balances[$charge->id] ?? 0) > 0)
            ->sum(fn (RentCharge $charge): int => $balances[$charge->id] ?? 0);

        $byProperty = [];
        $byTenant = [];

        foreach ($charges as $charge) {
            $property = $charge->contract->unit->property;
            $tenant = $charge->contract->tenant;

            $this->addAggregate($byProperty, $property->id, $property->name, 'expected', $charge->expected_amount_centimes);
            $this->addAggregate($byTenant, $tenant->id, $tenant->full_name, 'expected', $charge->expected_amount_centimes);
        }

        foreach ($payments as $payment) {
            $property = $payment->charge->contract->unit->property;
            $tenant = $payment->charge->contract->tenant;

            $this->addAggregate($byProperty, $property->id, $property->name, 'collected', $payment->amount_centimes);
            $this->addAggregate($byTenant, $tenant->id, $tenant->full_name, 'collected', $payment->amount_centimes);
        }

        $outstandingByProperty = $this->rentOutstandingByProperty($period->end, $propertyId);
        $propertyNames = Property::query()
            ->whereIn('id', array_keys($outstandingByProperty))
            ->pluck('name', 'id');

        foreach ($outstandingByProperty as $id => $amount) {
            $this->addAggregate(
                $byProperty,
                $id,
                (string) ($propertyNames[$id] ?? __('reports.unknown_property')),
                'outstanding',
                $amount,
            );
        }

        return [
            'expected' => $expected,
            'collected' => $collected,
            'outstanding' => $this->rentOutstanding($period->end, $propertyId),
            'overdue' => $overdue,
            'collection_rate' => $this->collectionRate($collected, $expected),
            'by_property' => $this->sortAggregates($byProperty),
            'by_tenant' => $this->sortAggregates($byTenant),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function utilityReport(ReportPeriod $period, ?int $propertyId = null, ?UtilityType $type = null): array
    {
        $invoices = [UtilityType::Electricity->value => 0, UtilityType::Water->value => 0];
        $invoiceCounts = [UtilityType::Electricity->value => 0, UtilityType::Water->value => 0];
        $unknownCounts = [UtilityType::Electricity->value => 0, UtilityType::Water->value => 0];
        $payments = [UtilityType::Electricity->value => 0, UtilityType::Water->value => 0];

        UtilityBill::query()
            ->issuedBetween($period->start, $period->end)
            ->when($propertyId !== null, fn (Builder $query) => $query->forProperty($propertyId))
            ->when($type !== null, fn (Builder $query) => $query->forType($type))
            ->get(['utility_type', 'amount_centimes'])
            ->each(function (UtilityBill $bill) use (&$invoices, &$invoiceCounts, &$unknownCounts): void {
                $key = $bill->utility_type->value;
                $invoiceCounts[$key]++;

                if ($bill->amount_centimes === null) {
                    $unknownCounts[$key]++;

                    return;
                }

                $invoices[$key] += $bill->amount_centimes;
            });

        UtilityPayment::query()
            ->where('status', UtilityPaymentStatus::Valid)
            ->whereBetween('payment_date', [$period->start->toDateString(), $period->end->toDateString()])
            ->when($propertyId !== null, fn (Builder $query) => $query
                ->whereHas('bill', fn (Builder $query) => $query->forProperty($propertyId)))
            ->when($type !== null, fn (Builder $query) => $query
                ->whereHas('bill', fn (Builder $query) => $query->forType($type)))
            ->with(['bill:id,utility_type'])
            ->get(['utility_bill_id', 'amount_centimes'])
            ->each(function (UtilityPayment $payment) use (&$payments): void {
                $payments[$payment->bill->utility_type->value] += $payment->amount_centimes;
            });

        $outstanding = $this->utilityOutstandingByType($period->end, $propertyId, $type);

        $consumption = [UtilityType::Electricity->value => 0.0, UtilityType::Water->value => 0.0];

        foreach ([UtilityType::Electricity, UtilityType::Water] as $utilityType) {
            if ($type !== null && $type !== $utilityType) {
                continue;
            }

            $consumption[$utilityType->value] = $this->consumption($utilityType, $period->start, $period->end, $propertyId);
        }

        return [
            'invoices' => $invoices,
            'invoice_counts' => $invoiceCounts,
            'unknown_counts' => $unknownCounts,
            'payments' => $payments,
            'outstanding' => $outstanding,
            'consumption' => $consumption,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function expenseReport(ReportPeriod $period, ?int $propertyId = null, ?int $categoryId = null): array
    {
        $expenses = Expense::query()
            ->whereBetween('expense_date', [$period->start->toDateString(), $period->end->toDateString()])
            ->when($propertyId !== null, fn (Builder $query) => $query->forProperty($propertyId))
            ->when($categoryId !== null, fn (Builder $query) => $query->where('expense_category_id', $categoryId))
            ->with(['category', 'property', 'unit.property'])
            ->orderBy('expense_date')
            ->orderBy('id')
            ->get();

        $known = $expenses->whereNotNull('amount_centimes');
        $paid = $known->where('is_paid', true);
        $unpaid = $known->where('is_paid', false);

        $byCategory = [];
        $byProperty = [];
        $byMonth = [];

        $propertyNames = Property::query()->pluck('name', 'id')->all();

        foreach ($expenses as $expense) {
            $categoryKey = $expense->expense_category_id;

            if ($categoryKey === null) {
                $categoryKey = 0;
                $categoryName = __('reports.uncategorized');
            } else {
                $categoryName = $expense->category->name;
            }

            $this->addAggregate($byCategory, $categoryKey, $categoryName, 'count', 1);
            $this->addAggregate($byCategory, $categoryKey, $categoryName, 'paid_count', $expense->is_paid ? 1 : 0);

            if ($expense->amount_centimes !== null) {
                $this->addAggregate($byCategory, $categoryKey, $categoryName, 'known', $expense->amount_centimes);
            }

            $propertyKey = $expense->property_id;

            if ($propertyKey === null && $expense->unit_id !== null) {
                $propertyKey = $expense->unit->property_id;
            }

            $propertyKey ??= 0;
            $propertyName = $propertyNames[$propertyKey] ?? __('reports.portfolio_wide');

            $this->addAggregate($byProperty, $propertyKey, $propertyName, 'count', 1);

            if ($expense->amount_centimes !== null) {
                $this->addAggregate($byProperty, $propertyKey, $propertyName, 'known', $expense->amount_centimes);

                if ($expense->is_paid) {
                    $this->addAggregate($byProperty, $propertyKey, $propertyName, 'paid', $expense->amount_centimes);
                }
            }

            $monthKey = $expense->expense_date->format('Y-m');
            $monthLabel = $expense->expense_date->translatedFormat('M Y');
            $this->addAggregate($byMonth, $monthKey, $monthLabel, 'count', 1);

            if ($expense->amount_centimes !== null) {
                $this->addAggregate($byMonth, $monthKey, $monthLabel, 'known', $expense->amount_centimes);
            }
        }

        return [
            'known_total' => (int) $known->sum('amount_centimes'),
            'paid_total' => (int) $paid->sum('amount_centimes'),
            'unpaid_total' => (int) $unpaid->sum('amount_centimes'),
            'paid_count' => $paid->count(),
            'unpaid_count' => $unpaid->count(),
            'unknown_count' => $expenses->whereNull('amount_centimes')->count(),
            'total_count' => $expenses->count(),
            'by_category' => $this->sortAggregates($byCategory),
            'by_property' => $this->sortAggregates($byProperty),
            'by_month' => array_values($byMonth),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function performanceReport(ReportPeriod $period, ?int $propertyId = null): array
    {
        $properties = Property::query()
            ->when($propertyId !== null, fn (Builder $query) => $query->whereKey($propertyId))
            ->orderBy('name')
            ->get(['id', 'name']);

        $rows = [];

        foreach ($properties as $property) {
            $rows[$property->id] = [
                'property_id' => $property->id,
                'property' => $property->name,
                'rent_charged' => 0,
                'rent_collected' => 0,
                'utility_payments' => 0,
                'expenses_paid' => 0,
                'net_cash_flow' => 0,
                'outstanding_rent' => 0,
                'outstanding_utility' => 0,
                'unknown_expenses' => 0,
            ];
        }

        RentCharge::query()
            ->whereBetween('billing_month', [$period->start->toDateString(), $period->end->toDateString()])
            ->when($propertyId !== null, fn (Builder $query) => $query
                ->whereHas('contract.unit', fn (Builder $query) => $query
                    ->where('property_id', $propertyId)))
            ->with(['contract.unit:id,property_id'])
            ->get(['rental_contract_id', 'expected_amount_centimes'])
            ->each(function (RentCharge $charge) use (&$rows): void {
                $propertyId = $charge->contract->unit->property_id;

                if (isset($rows[$propertyId])) {
                    $rows[$propertyId]['rent_charged'] += $charge->expected_amount_centimes;
                }
            });

        RentPayment::query()
            ->where('status', RentPaymentStatus::Valid)
            ->whereBetween('payment_date', [$period->start->toDateString(), $period->end->toDateString()])
            ->when($propertyId !== null, fn (Builder $query) => $query
                ->whereHas('charge.contract.unit', fn (Builder $query) => $query
                    ->where('property_id', $propertyId)))
            ->with(['charge.contract.unit:id,property_id'])
            ->get(['rent_charge_id', 'amount_centimes'])
            ->each(function (RentPayment $payment) use (&$rows): void {
                $propertyId = $payment->charge->contract->unit->property_id;

                if (isset($rows[$propertyId])) {
                    $rows[$propertyId]['rent_collected'] += $payment->amount_centimes;
                }
            });

        UtilityPayment::query()
            ->where('status', UtilityPaymentStatus::Valid)
            ->whereBetween('payment_date', [$period->start->toDateString(), $period->end->toDateString()])
            ->when($propertyId !== null, fn (Builder $query) => $query
                ->whereHas('bill', fn (Builder $query) => $query->forProperty($propertyId)))
            ->with(['bill:id,property_id,unit_id', 'bill.unit:id,property_id'])
            ->get(['utility_bill_id', 'amount_centimes'])
            ->each(function (UtilityPayment $payment) use (&$rows): void {
                $bill = $payment->bill;
                $propertyId = $bill->property_id;

                if ($propertyId === null && $bill->unit_id !== null) {
                    $propertyId = $bill->unit->property_id;
                }

                if ($propertyId !== null && isset($rows[$propertyId])) {
                    $rows[$propertyId]['utility_payments'] += $payment->amount_centimes;
                }
            });

        Expense::query()
            ->knownAmount()
            ->paid()
            ->whereNotNull('payment_date')
            ->whereBetween('payment_date', [$period->start->toDateString(), $period->end->toDateString()])
            ->when($propertyId !== null, fn (Builder $query) => $query->forProperty($propertyId))
            ->with(['unit:id,property_id'])
            ->get(['property_id', 'unit_id', 'amount_centimes'])
            ->each(function (Expense $expense) use (&$rows): void {
                $propertyId = $expense->property_id;

                if ($propertyId === null && $expense->unit_id !== null) {
                    $propertyId = $expense->unit->property_id;
                }

                if ($propertyId !== null && isset($rows[$propertyId])) {
                    $rows[$propertyId]['expenses_paid'] += (int) $expense->amount_centimes;
                }
            });

        $unknown = Expense::query()
            ->unknownAmount()
            ->whereBetween('expense_date', [$period->start->toDateString(), $period->end->toDateString()])
            ->when($propertyId !== null, fn (Builder $query) => $query->forProperty($propertyId))
            ->with(['unit:id,property_id'])
            ->get(['property_id', 'unit_id'])
            ->countBy(function (Expense $expense): int {
                $propertyId = $expense->property_id;

                if ($propertyId === null && $expense->unit_id !== null) {
                    $propertyId = $expense->unit->property_id;
                }

                return $propertyId ?? 0;
            });

        foreach ($unknown as $key => $count) {
            if (isset($rows[$key])) {
                $rows[$key]['unknown_expenses'] = $count;
            }
        }

        $outstandingRent = $this->rentOutstandingByProperty($period->end, $propertyId);
        $outstandingUtility = $this->utilityOutstandingByProperty($period->end);

        foreach ($rows as $key => $row) {
            $rows[$key]['outstanding_rent'] = $outstandingRent[$key] ?? 0;
            $rows[$key]['outstanding_utility'] = $outstandingUtility[$key] ?? 0;
            $rows[$key]['net_cash_flow'] = $row['rent_collected'] - $row['utility_payments'] - $row['expenses_paid'];
        }

        $rows = array_values($rows);

        return [
            'rows' => $rows,
            'totals' => [
                'rent_charged' => array_sum(array_column($rows, 'rent_charged')),
                'rent_collected' => array_sum(array_column($rows, 'rent_collected')),
                'utility_payments' => array_sum(array_column($rows, 'utility_payments')),
                'expenses_paid' => array_sum(array_column($rows, 'expenses_paid')),
                'net_cash_flow' => array_sum(array_column($rows, 'net_cash_flow')),
                'outstanding_rent' => array_sum(array_column($rows, 'outstanding_rent')),
                'outstanding_utility' => array_sum(array_column($rows, 'outstanding_utility')),
                'unknown_expenses' => array_sum(array_column($rows, 'unknown_expenses')),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function annualReport(int $year, ?int $propertyId = null): array
    {
        $period = ReportPeriod::forYear($year);
        $months = $this->monthlySeries($period->start, $period->end, $propertyId);

        $unknown = Expense::query()
            ->unknownAmount()
            ->whereBetween('expense_date', [$period->start->toDateString(), $period->end->toDateString()])
            ->when($propertyId !== null, fn (Builder $query) => $query->forProperty($propertyId))
            ->count();

        return [
            'year' => $year,
            'months' => $months,
            'outstanding_rent' => $this->rentOutstanding($period->end, $propertyId),
            'outstanding_utility' => array_sum($this->utilityOutstandingByType($period->end, $propertyId)),
            'unknown_expenses' => $unknown,
            'totals' => [
                'expected_rent' => array_sum(array_column($months, 'expected_rent')),
                'collected_rent' => array_sum(array_column($months, 'collected_rent')),
                'electricity_payments' => array_sum(array_column($months, 'electricity_payments')),
                'water_payments' => array_sum(array_column($months, 'water_payments')),
                'expenses_paid' => array_sum(array_column($months, 'expenses_paid')),
                'net_cash_flow' => array_sum(array_column($months, 'net_cash_flow')),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function recentLists(?int $propertyId = null): array
    {
        $rentPayments = RentPayment::query()
            ->where('status', RentPaymentStatus::Valid)
            ->when($propertyId !== null, fn (Builder $query) => $query
                ->whereHas('charge.contract.unit', fn (Builder $query) => $query
                    ->where('property_id', $propertyId)))
            ->with(['charge.contract.unit.property', 'charge.contract.tenant'])
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $utilityPayments = UtilityPayment::query()
            ->where('status', UtilityPaymentStatus::Valid)
            ->when($propertyId !== null, fn (Builder $query) => $query
                ->whereHas('bill', fn (Builder $query) => $query->forProperty($propertyId)))
            ->with(['bill.property', 'bill.unit.property'])
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $expenses = Expense::query()
            ->when($propertyId !== null, fn (Builder $query) => $query->forProperty($propertyId))
            ->with(['category', 'property', 'unit.property'])
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $documents = Document::query()
            ->when($propertyId !== null, fn (Builder $query) => $query->forProperty($propertyId))
            ->orderByDesc('uploaded_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $overdueCharges = RentCharge::query()
            ->overdue()
            ->when($propertyId !== null, fn (Builder $query) => $query
                ->whereHas('contract.unit', fn (Builder $query) => $query
                    ->where('property_id', $propertyId)))
            ->with(['contract.unit.property', 'contract.tenant'])
            ->orderBy('due_date')
            ->limit(5)
            ->get();

        $unpaidBills = UtilityBill::query()
            ->overdue()
            ->when($propertyId !== null, fn (Builder $query) => $query->forProperty($propertyId))
            ->with(['property', 'unit.property'])
            ->orderBy('due_date')
            ->limit(5)
            ->get();

        $upcomingCharges = RentCharge::query()
            ->whereDate('due_date', '>=', today())
            ->whereDate('due_date', '<=', today()->addDays(30))
            ->when($propertyId !== null, fn (Builder $query) => $query
                ->whereHas('contract.unit', fn (Builder $query) => $query
                    ->where('property_id', $propertyId)))
            ->with(['contract.unit.property', 'contract.tenant', 'validPayments'])
            ->orderBy('due_date')
            ->get()
            ->filter(fn (RentCharge $charge): bool => $charge->balanceCentimes() > 0)
            ->take(5);

        return [
            'rent_payments' => $rentPayments,
            'utility_payments' => $utilityPayments,
            'expenses' => $expenses,
            'documents' => $documents,
            'overdue_charges' => $overdueCharges,
            'unpaid_bills' => $unpaidBills,
            'upcoming_charges' => $upcomingCharges,
        ];
    }

    private function rentOutstanding(CarbonInterface $asOf, ?int $propertyId): int
    {
        return (int) array_sum($this->rentOutstandingByProperty($asOf, $propertyId));
    }

    /**
     * @return array<int, int>
     */
    private function rentOutstandingByProperty(CarbonInterface $asOf, ?int $propertyId): array
    {
        $rows = [];

        RentCharge::query()
            ->whereDate('billing_month', '<=', CarbonImmutable::instance($asOf)->toDateString())
            ->when($propertyId !== null, fn (Builder $query) => $query
                ->whereHas('contract.unit', fn (Builder $query) => $query
                    ->where('property_id', $propertyId)))
            ->with(['contract.unit:id,property_id'])
            ->withSum(
                ['validPayments as paid_amount' => fn (Builder $query) => $query
                    ->whereDate('payment_date', '<=', CarbonImmutable::instance($asOf)->toDateString())],
                'amount_centimes',
            )
            ->get(['id', 'rental_contract_id', 'expected_amount_centimes'])
            ->each(function (RentCharge $charge) use (&$rows): void {
                $propertyId = $charge->contract->unit->property_id;
                $balance = max(0, $charge->expected_amount_centimes - (int) $charge->getAttribute('paid_amount'));
                $rows[$propertyId] = ($rows[$propertyId] ?? 0) + $balance;
            });

        return $rows;
    }

    /**
     * @return array<string, int>
     */
    private function utilityOutstandingByType(CarbonInterface $asOf, ?int $propertyId, ?UtilityType $type = null): array
    {
        $rows = [UtilityType::Electricity->value => 0, UtilityType::Water->value => 0];

        UtilityBill::query()
            ->whereNotNull('amount_centimes')
            ->where(function (Builder $query) use ($asOf): void {
                $query->whereDate('issue_date', '<=', CarbonImmutable::instance($asOf)->toDateString())
                    ->orWhere(function (Builder $query) use ($asOf): void {
                        $query->whereNull('issue_date')
                            ->whereDate('due_date', '<=', CarbonImmutable::instance($asOf)->toDateString());
                    });
            })
            ->when($propertyId !== null, fn (Builder $query) => $query->forProperty($propertyId))
            ->when($type !== null, fn (Builder $query) => $query->forType($type))
            ->withSum(
                ['validPayments as paid_amount' => fn (Builder $query) => $query
                    ->whereDate('payment_date', '<=', CarbonImmutable::instance($asOf)->toDateString())],
                'amount_centimes',
            )
            ->get(['id', 'utility_type', 'amount_centimes'])
            ->each(function (UtilityBill $bill) use (&$rows): void {
                $balance = max(0, (int) $bill->amount_centimes - (int) $bill->getAttribute('paid_amount'));
                $rows[$bill->utility_type->value] += $balance;
            });

        return $rows;
    }

    /**
     * @return array<int, int>
     */
    private function utilityOutstandingByProperty(CarbonInterface $asOf): array
    {
        $rows = [];

        UtilityBill::query()
            ->whereNotNull('amount_centimes')
            ->where(function (Builder $query) use ($asOf): void {
                $query->whereDate('issue_date', '<=', CarbonImmutable::instance($asOf)->toDateString())
                    ->orWhere(function (Builder $query) use ($asOf): void {
                        $query->whereNull('issue_date')
                            ->whereDate('due_date', '<=', CarbonImmutable::instance($asOf)->toDateString());
                    });
            })
            ->with(['unit:id,property_id'])
            ->withSum(
                ['validPayments as paid_amount' => fn (Builder $query) => $query
                    ->whereDate('payment_date', '<=', CarbonImmutable::instance($asOf)->toDateString())],
                'amount_centimes',
            )
            ->get(['id', 'property_id', 'unit_id', 'amount_centimes'])
            ->each(function (UtilityBill $bill) use (&$rows): void {
                $propertyId = $bill->property_id;

                if ($propertyId === null && $bill->unit_id !== null) {
                    $propertyId = $bill->unit->property_id;
                }

                if ($propertyId === null) {
                    return;
                }

                $balance = max(0, (int) $bill->amount_centimes - (int) $bill->getAttribute('paid_amount'));
                $rows[$propertyId] = ($rows[$propertyId] ?? 0) + $balance;
            });

        return $rows;
    }

    private function consumption(
        UtilityType $type,
        CarbonInterface $start,
        CarbonInterface $end,
        ?int $propertyId,
    ): float {
        $readings = MeterReading::query()
            ->whereHas('meter', function (Builder $query) use ($type, $propertyId): void {
                $query->where('utility_type', $type)
                    ->when($propertyId !== null, fn (Builder $query) => $query
                        ->where(function (Builder $query) use ($propertyId): void {
                            $query->where('property_id', $propertyId)
                                ->orWhereHas('unit', fn (Builder $query) => $query
                                    ->where('property_id', $propertyId));
                        }));
            })
            ->whereDate('reading_date', '<=', CarbonImmutable::instance($end)->toDateString())
            ->orderBy('utility_meter_id')
            ->orderBy('reading_date')
            ->orderBy('id')
            ->get(['id', 'utility_meter_id', 'reading_date', 'reading_value']);

        $total = 0.0;
        $previousByMeter = [];
        $startDate = CarbonImmutable::instance($start)->startOfDay();

        foreach ($readings as $reading) {
            $meterId = $reading->utility_meter_id;

            if (isset($previousByMeter[$meterId]) && $reading->reading_date->greaterThanOrEqualTo($startDate)) {
                $total += max(0, $reading->reading_value - $previousByMeter[$meterId]);
            }

            $previousByMeter[$meterId] = $reading->reading_value;
        }

        return round($total, 3);
    }

    private function collectionRate(int $collected, int $expected): float
    {
        if ($expected <= 0) {
            return 0.0;
        }

        return round($collected / $expected * 100, 1);
    }

    /**
     * @param  array<int|string, array<string, mixed>>  $rows
     */
    private function addAggregate(array &$rows, int|string $key, string $label, string $field, int|float $amount): void
    {
        if (! isset($rows[$key])) {
            $rows[$key] = ['id' => $key, 'label' => $label];
        }

        $rows[$key][$field] = ($rows[$key][$field] ?? 0) + $amount;
    }

    /**
     * @param  array<int|string, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    private function sortAggregates(array $rows): array
    {
        $rows = array_values($rows);

        usort($rows, fn (array $left, array $right): int => strcmp((string) $left['label'], (string) $right['label']));

        return $rows;
    }
}
