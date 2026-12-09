<?php

namespace App\Livewire;

use App\Models\Property;
use App\Services\Reports\ReportPeriod;
use App\Services\Reports\ReportService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

class Dashboard extends Component
{
    #[Url(except: 'current_month')]
    public string $periodPreset = 'current_month';

    #[Url(except: '')]
    public string $propertyId = '';

    public function render(ReportService $reports): View
    {
        $period = ReportPeriod::fromInputs($this->periodPreset);
        $propertyId = ctype_digit($this->propertyId) ? (int) $this->propertyId : null;

        $chartPeriod = ReportPeriod::trailingMonths(6);
        $series = $reports->monthlySeries($chartPeriod->start, $chartPeriod->end, $propertyId);

        return view('livewire.dashboard', [
            'period' => $period,
            'propertyId' => $propertyId,
            'kpis' => $reports->kpis($period, $propertyId),
            'chartPeriod' => $chartPeriod,
            'series' => $series,
            'lists' => $reports->recentLists($propertyId),
            'properties' => Property::query()->active()->orderBy('name')->get(),
            'presets' => $this->presetOptions(),
            'status' => $this->statusItems(),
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
        ];
    }

    /**
     * @return array<int, array{label: string, value: string}>
     */
    private function statusItems(): array
    {
        $database = (string) config('database.default');

        return [
            [
                'label' => 'dashboard.owner',
                'value' => (string) auth()->user()->email,
            ],
            [
                'label' => 'dashboard.database',
                'value' => $database === 'sqlite' ? 'SQLite' : ucfirst($database),
            ],
            [
                'label' => 'dashboard.currency',
                'value' => config('property.currency.code').' · '.config('property.currency.symbol'),
            ],
            [
                'label' => 'dashboard.timezone',
                'value' => (string) config('app.timezone'),
            ],
            [
                'label' => 'dashboard.language',
                'value' => (string) config('property.locales.'.config('app.locale'), config('app.locale')),
            ],
            [
                'label' => 'dashboard.documents',
                'value' => __('dashboard.storage_private'),
            ],
        ];
    }
}
