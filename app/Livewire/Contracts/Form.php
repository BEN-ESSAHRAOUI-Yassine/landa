<?php

namespace App\Livewire\Contracts;

use App\Enums\ContractStatus;
use App\Enums\UnitStatus;
use App\Models\RentalContract;
use App\Models\Tenant;
use App\Models\Unit;
use App\Support\Money;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Throwable;

class Form extends Component
{
    public ?int $contractId = null;

    public ?int $unit_id = null;

    public ?int $tenant_id = null;

    public string $start_date = '';

    public string $end_date = '';

    public string $monthly_rent = '';

    public string $deposit = '';

    public int $due_day = 5;

    public string $status = 'draft';

    public bool $overlap_confirmed = false;

    public string $notes = '';

    public function mount(?RentalContract $contract = null): void
    {
        if ($contract !== null) {
            abort_unless(
                in_array($contract->status, [ContractStatus::Draft, ContractStatus::Active], true),
                403,
                __('contracts.not_editable'),
            );

            $this->contractId = $contract->id;
            $this->unit_id = $contract->unit_id;
            $this->tenant_id = $contract->tenant_id;
            $this->start_date = $contract->start_date->toDateString();
            $this->end_date = $contract->end_date?->toDateString() ?? '';
            $this->monthly_rent = Money::fromCentimes($contract->monthly_rent_centimes)->format(false);
            $this->deposit = $contract->deposit_centimes !== null
                ? Money::fromCentimes($contract->deposit_centimes)->format(false)
                : '';
            $this->due_day = $contract->due_day;
            $this->status = $contract->status->value;
            $this->overlap_confirmed = $contract->overlap_confirmed;
            $this->notes = $contract->notes ?? '';

            return;
        }

        $this->start_date = now()->toDateString();
        $this->due_day = (int) config('property.default_rent_due_day', 5);
        $this->unit_id = $this->positiveIntegerFromQuery('unit');
        $this->tenant_id = $this->positiveIntegerFromQuery('tenant');

        if ($this->unit_id !== null) {
            $this->fillRentFromUnit();
        }
    }

    public function updatedUnitId(): void
    {
        $this->fillRentFromUnit();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'unit_id' => ['required', 'integer', 'exists:units,id'],
            'tenant_id' => ['required', 'integer', 'exists:tenants,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'monthly_rent' => ['required', 'string', 'max:30'],
            'deposit' => ['nullable', 'string', 'max:30'],
            'due_day' => ['required', 'integer', 'between:1,28'],
            'status' => ['required', Rule::enum(ContractStatus::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function save(): void
    {
        $this->validate();

        $existing = $this->contractId !== null
            ? RentalContract::findOrFail($this->contractId)
            : null;

        if ($existing !== null) {
            if ($existing->unit_id !== $this->unit_id) {
                $this->addError('unit_id', __('contracts.unit_locked'));

                return;
            }

            if ($existing->tenant_id !== $this->tenant_id) {
                $this->addError('tenant_id', __('contracts.tenant_locked'));

                return;
            }

            if ($existing->status->value !== $this->status) {
                $this->addError('status', __('contracts.status_locked'));

                return;
            }
        }

        $unit = Unit::find($this->unit_id);

        if ($unit === null || $unit->status === UnitStatus::Inactive) {
            $this->addError('unit_id', __('contracts.unit_inactive'));

            return;
        }

        $monthlyRent = Money::tryFromMajorUnits($this->monthly_rent);

        if ($monthlyRent === null || $monthlyRent->isNegative() || $monthlyRent->isZero()) {
            $this->addError('monthly_rent', __('validation.numeric', [
                'attribute' => __('contracts.monthly_rent'),
            ]));

            return;
        }

        $deposit = null;

        if ($this->deposit !== '') {
            $parsedDeposit = Money::tryFromMajorUnits($this->deposit);

            if ($parsedDeposit === null || $parsedDeposit->isNegative()) {
                $this->addError('deposit', __('validation.numeric', [
                    'attribute' => __('contracts.deposit'),
                ]));

                return;
            }

            $deposit = $parsedDeposit->centimes;
        }

        $overlap = $this->hasOverlap();

        if ($this->status === ContractStatus::Active->value && $overlap && ! $this->overlap_confirmed) {
            $this->addError('overlap_confirmed', __('contracts.cannot_activate_overlap'));

            return;
        }

        $payload = [
            'unit_id' => $this->unit_id,
            'tenant_id' => $this->tenant_id,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date !== '' ? $this->end_date : null,
            'monthly_rent_centimes' => $monthlyRent->centimes,
            'deposit_centimes' => $deposit,
            'due_day' => $this->due_day,
            'status' => $this->status,
            'overlap_confirmed' => $overlap && $this->overlap_confirmed,
            'notes' => $this->notes !== '' ? $this->notes : null,
        ];

        if ($existing !== null) {
            $existing->update($payload);
            $contract = $existing;
            Flux::toast(__('contracts.updated'));
        } else {
            $contract = RentalContract::create($payload);
            Flux::toast(__('contracts.created'));
        }

        $this->redirect(route('contracts.show', $contract), navigate: true);
    }

    public function render(): View
    {
        $units = Unit::query()
            ->where('status', '!=', UnitStatus::Inactive)
            ->with('property')
            ->orderBy('name')
            ->get();

        if ($this->unit_id !== null && ! $units->contains('id', $this->unit_id)) {
            $current = Unit::with('property')->find($this->unit_id);

            if ($current !== null) {
                $units->push($current);
            }
        }

        $tenants = Tenant::query()
            ->active()
            ->orderBy('full_name')
            ->get();

        if ($this->tenant_id !== null && ! $tenants->contains('id', $this->tenant_id)) {
            $current = Tenant::find($this->tenant_id);

            if ($current !== null) {
                $tenants->push($current);
            }
        }

        return view('livewire.contracts.form', [
            'units' => $units->sortBy('name')->values(),
            'tenants' => $tenants->sortBy('full_name')->values(),
            'statuses' => ContractStatus::options(),
            'overlap' => $this->hasOverlap(),
        ]);
    }

    private function fillRentFromUnit(): void
    {
        if ($this->monthly_rent !== '' || $this->unit_id === null) {
            return;
        }

        $rent = Unit::find($this->unit_id)?->monthly_rent_centimes;

        if ($rent !== null) {
            $this->monthly_rent = Money::fromCentimes($rent)->format(false);
        }
    }

    private function hasOverlap(): bool
    {
        if ($this->unit_id === null || $this->start_date === '' || $this->status !== ContractStatus::Active->value) {
            return false;
        }

        try {
            $start = Carbon::parse($this->start_date);
            $end = $this->end_date !== '' ? Carbon::parse($this->end_date) : null;
        } catch (Throwable) {
            return false;
        }

        return RentalContract::query()
            ->overlapping($start, $end, $this->contractId)
            ->where('unit_id', $this->unit_id)
            ->exists();
    }

    private function positiveIntegerFromQuery(string $key): ?int
    {
        $value = request()->query($key);

        if (! is_scalar($value) || (int) $value <= 0) {
            return null;
        }

        return (int) $value;
    }
}
