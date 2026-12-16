<?php

namespace App\Livewire\Utilities\Meters;

use App\Enums\UtilityMeterStatus;
use App\Models\Bill;
use App\Models\UtilityMeter;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Component;

class Show extends Component
{
    public UtilityMeter $meter;

    public function mount(UtilityMeter $meter): void
    {
        $this->meter = $meter;
        $this->loadRelations();
    }

    public function toggleStatus(): void
    {
        $this->meter->forceFill([
            'status' => $this->meter->status === UtilityMeterStatus::Active
                ? UtilityMeterStatus::Inactive
                : UtilityMeterStatus::Active,
        ])->save();

        $this->refreshMeter();

        Flux::toast($this->meter->isActive()
            ? __('utilities.meter_activated')
            : __('utilities.meter_deactivated'));
    }

    public function render(): View
    {
        $bills = $this->meter->bills()
            ->counted()
            ->with(['category', 'allocations'])
            ->orderByDesc('billing_period')
            ->orderByDesc('id')
            ->get();

        $series = $this->monthlyBillSeries($bills);

        return view('livewire.utilities.meters.show', [
            'bills' => $bills,
            'series' => $series,
            'chartMax' => max(1, max(array_column($series, 'amount') ?: [0])),
            'totalBilled' => (int) $bills->sum('amount'),
            'paidToSupplier' => (int) $bills->where('paid_to_supplier', true)->sum('amount'),
            'totalAllocated' => (int) $bills->sum(fn (Bill $bill): int => (int) $bill->allocations->sum('amount')),
        ]);
    }

    /**
     * @param  Collection<int, Bill>  $bills
     * @return array<int, array{key: string, label: string, amount: int}>
     */
    private function monthlyBillSeries(Collection $bills): array
    {
        return $bills
            ->groupBy('billing_period')
            ->sortKeys()
            ->take(-12)
            ->map(fn (Collection $group, string $key): array => [
                'key' => $key,
                'label' => Bill::formatBillingPeriod($key),
                'amount' => (int) $group->sum('amount'),
            ])
            ->values()
            ->all();
    }

    private function refreshMeter(): void
    {
        $this->meter->refresh();
        $this->loadRelations();
    }

    private function loadRelations(): void
    {
        $this->meter->load(['property', 'units.property']);
    }
}
