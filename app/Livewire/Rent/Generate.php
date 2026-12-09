<?php

namespace App\Livewire\Rent;

use App\Enums\ContractStatus;
use App\Models\Property;
use App\Models\RentalContract;
use App\Services\RentChargeGenerator;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Livewire\Component;
use Throwable;

class Generate extends Component
{
    public string $month = '';

    public string $property_id = '';

    public string $contract_id = '';

    /**
     * @var array{
     *     month: string,
     *     created: int,
     *     skipped: int,
     *     rows: array<int, array{label: string, created: bool, reason: string|null}>
     * }|null
     */
    public ?array $report = null;

    public function mount(): void
    {
        $this->month = now()->format('Y-m');
    }

    public function updatedPropertyId(): void
    {
        $this->contract_id = '';
        $this->report = null;
    }

    public function updatedMonth(): void
    {
        $this->report = null;
    }

    public function updatedContractId(): void
    {
        $this->report = null;
    }

    public function generate(RentChargeGenerator $generator): void
    {
        $this->validate([
            'month' => ['required', 'date_format:Y-m'],
            'property_id' => ['nullable', 'integer', 'exists:properties,id'],
            'contract_id' => ['nullable', 'integer', 'exists:rental_contracts,id'],
        ]);

        $month = $this->previewMonth();

        if ($month === null) {
            $this->addError('month', __('validation.date_format', [
                'attribute' => __('rent.month'),
                'format' => 'AAAA-MM',
            ]));

            return;
        }

        $propertyId = $this->propertyId();
        $contractId = $this->contractId();

        if ($propertyId !== null && $contractId !== null) {
            $contract = RentalContract::query()->with('unit')->find($contractId);

            if ($contract === null || $contract->unit->property_id !== $propertyId) {
                $this->addError('contract_id', __('rent.contract_mismatch'));

                return;
            }
        }

        $result = $generator->generate($month, $propertyId, $contractId);

        $reportRows = [];

        foreach ($result['rows'] as $row) {
            $reportRows[] = [
                'label' => $row['contract']->unit->property->name.' · '.$row['contract']->unit->name,
                'created' => $row['created'],
                'reason' => $row['reason'],
            ];
        }

        $this->report = [
            'month' => $result['month']->toDateString(),
            'created' => $result['created'],
            'skipped' => $result['skipped'],
            'rows' => $reportRows,
        ];

        Flux::toast(__('rent.generated_message'));
    }

    public function render(): View
    {
        $month = $this->previewMonth();
        $propertyId = $this->propertyId();
        $contractId = $this->contractId();

        $preview = $month !== null
            ? app(RentChargeGenerator::class)->preview($month, $propertyId, $contractId)
            : null;

        $contractsQuery = RentalContract::query()
            ->where('status', ContractStatus::Active)
            ->with(['unit.property', 'tenant'])
            ->orderBy('start_date');

        if ($propertyId !== null) {
            $contractsQuery->whereHas('unit', fn ($query) => $query->where('property_id', $propertyId));
        }

        return view('livewire.rent.generate', [
            'preview' => $preview,
            'properties' => Property::query()->active()->orderBy('name')->get(),
            'contracts' => $contractsQuery->get(),
        ]);
    }

    private function previewMonth(): ?Carbon
    {
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->month) !== 1) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $this->month.'-01')->startOfMonth();
        } catch (Throwable) {
            return null;
        }
    }

    private function propertyId(): ?int
    {
        return ctype_digit($this->property_id) ? (int) $this->property_id : null;
    }

    private function contractId(): ?int
    {
        return ctype_digit($this->contract_id) ? (int) $this->contract_id : null;
    }
}
