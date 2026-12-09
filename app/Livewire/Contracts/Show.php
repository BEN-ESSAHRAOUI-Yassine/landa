<?php

namespace App\Livewire\Contracts;

use App\Enums\ContractStatus;
use App\Models\RentalContract;
use App\Support\Money;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Livewire\Component;

class Show extends Component
{
    public RentalContract $contract;

    public string $termination_date = '';

    public string $termination_reason = '';

    public function mount(RentalContract $contract): void
    {
        $this->contract = $contract;
        $this->termination_date = now()->toDateString();
        $this->loadRelations();
    }

    public function activate(): void
    {
        if ($this->contract->status !== ContractStatus::Draft) {
            return;
        }

        if ($this->contract->overlapsAnotherActiveContract() && ! $this->contract->overlap_confirmed) {
            $this->addError('activation', __('contracts.cannot_activate_overlap'));

            return;
        }

        $this->contract->update(['status' => ContractStatus::Active]);
        $this->refreshContract();
        Flux::toast(__('contracts.activated'));
    }

    public function complete(): void
    {
        if ($this->contract->status !== ContractStatus::Active) {
            return;
        }

        $this->contract->update([
            'status' => ContractStatus::Completed,
            'end_date' => $this->contract->end_date ?? today(),
            'overlap_confirmed' => false,
        ]);

        $this->refreshContract();
        Flux::toast(__('contracts.completed'));
    }

    public function terminate(): void
    {
        if (! in_array($this->contract->status, [ContractStatus::Draft, ContractStatus::Active], true)) {
            return;
        }

        $data = $this->validate([
            'termination_date' => ['required', 'date'],
            'termination_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $date = Carbon::parse($data['termination_date']);

        if ($date->lessThan($this->contract->start_date)) {
            $this->addError('termination_date', __('validation.after_or_equal', [
                'attribute' => __('contracts.termination_date'),
                'date' => $this->contract->start_date->translatedFormat('d/m/Y'),
            ]));

            return;
        }

        $this->contract->terminate($date, $data['termination_reason'] ?: null);

        $this->termination_reason = '';
        $this->refreshContract();
        Flux::toast(__('contracts.terminated'));
    }

    public function render(): View
    {
        return view('livewire.contracts.show', [
            'monthlyRent' => Money::fromCentimes($this->contract->monthly_rent_centimes),
            'deposit' => $this->contract->deposit_centimes !== null
                ? Money::fromCentimes($this->contract->deposit_centimes)
                : null,
        ]);
    }

    private function refreshContract(): void
    {
        $this->contract->refresh();
        $this->loadRelations();
    }

    private function loadRelations(): void
    {
        $this->contract->load([
            'unit.property',
            'tenant',
            'documents',
        ]);
    }
}
