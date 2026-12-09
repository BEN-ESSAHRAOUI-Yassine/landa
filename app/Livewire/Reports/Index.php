<?php

namespace App\Livewire\Reports;

use App\Enums\UtilityType;
use App\Models\ExpenseCategory;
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

    #[Url(except: '')]
    public string $categoryId = '';

    #[Url(except: '')]
    public string $utilityType = '';

    #[Url(except: 'rent')]
    public string $section = 'rent';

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
        $section = in_array($this->section, $this->sections(), true) ? $this->section : 'rent';
        $propertyId = ctype_digit($this->propertyId) ? (int) $this->propertyId : null;
        $categoryId = ctype_digit($this->categoryId) ? (int) $this->categoryId : null;
        $utilityType = UtilityType::tryFrom($this->utilityType);

        $data = match ($section) {
            'utility' => $reports->utilityReport($period, $propertyId, $utilityType),
            'expenses' => $reports->expenseReport($period, $propertyId, $categoryId),
            'performance' => $reports->performanceReport($period, $propertyId),
            'annual' => $reports->annualReport($period->start->year, $propertyId),
            default => $reports->rentReport($period, $propertyId),
        };

        return view('livewire.reports.index', [
            'period' => $period,
            'section' => $section,
            'sections' => $this->sectionOptions(),
            'data' => $data,
            'properties' => Property::query()->active()->orderBy('name')->get(),
            'categories' => ExpenseCategory::query()->orderBy('name')->get(),
            'utilityTypes' => UtilityType::options(),
            'presets' => $this->presetOptions(),
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function sections(): array
    {
        return ['rent', 'utility', 'expenses', 'performance', 'annual'];
    }

    /**
     * @return array<string, string>
     */
    private function sectionOptions(): array
    {
        return [
            'rent' => __('reports.sections.rent'),
            'utility' => __('reports.sections.utility'),
            'expenses' => __('reports.sections.expenses'),
            'performance' => __('reports.sections.performance'),
            'annual' => __('reports.sections.annual'),
        ];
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
