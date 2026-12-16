<?php

namespace App\Livewire\Reports;

use App\Models\BillAllocation;
use App\Models\Property;
use App\Services\Reports\ReportPeriod;
use App\Services\Reports\ReportService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

class Index extends Component
{
    #[Url(except: 'current_month')]
    public string $periodPreset = 'current_month';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    #[Url(except: '')]
    public string $propertyId = '';

    public function updatedPeriodPreset(): void
    {
        if ($this->periodPreset !== 'custom') {
            $this->from = '';
            $this->to = '';
        }
    }

    public function render(ReportService $reports): View
    {
        $period = ReportPeriod::fromInputs($this->periodPreset, $this->from, $this->to);
        $propertyId = ctype_digit($this->propertyId) ? (int) $this->propertyId : null;

        return view('livewire.reports.index', [
            'period' => $period,
            'kpis' => $reports->kpis($period, $propertyId),
            'series' => $reports->monthlySeries($period->start, $period->end, $propertyId),
            'billsByMeter' => $reports->billsByMeter($period, $propertyId),
            'supplierPayments' => $reports->supplierPaymentsByDate($period, $propertyId),
            'properties' => Property::query()->active()->orderBy('name')->get(),
            'presets' => $this->presetOptions(),
            'outstanding' => BillAllocation::query()
                ->whereHas('bill', fn ($query) => $query->counted())
                ->when($propertyId !== null, fn ($query) => $query
                    ->whereHas('bill', fn ($query) => $query->forProperty($propertyId)))
                ->with(['tenant', 'bill'])
                ->get()
                ->filter(fn (BillAllocation $allocation): bool => $allocation->balance() > 0)
                ->sortByDesc(fn (BillAllocation $allocation): int => $allocation->balance())
                ->take(20)
                ->values(),
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function presetOptions(): array
    {
        return [
            'current_month' => __('reports.presets.current_month'),
            'previous_month' => __('reports.presets.previous_month'),
            'current_quarter' => __('reports.presets.current_quarter'),
            'current_year' => __('reports.presets.current_year'),
            'custom' => __('reports.presets.custom'),
        ];
    }
}
