<?php

namespace App\Livewire\Properties;

use App\Enums\UnitStatus;
use App\Models\Property;
use App\Models\Unit;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Livewire\Component;

class Show extends Component
{
    public Property $property;

    public function mount(Property $property): void
    {
        $this->property = $property;
        $this->loadUnits();
    }

    public function archive(): void
    {
        if (! $this->property->archive()) {
            Flux::toast(__('properties.cannot_archive'), variant: 'danger');

            return;
        }

        $this->refreshProperty();
        Flux::toast(__('properties.archived_message'));
    }

    public function restore(): void
    {
        $this->property->restore();
        $this->refreshProperty();
        Flux::toast(__('properties.restored_message'));
    }

    public function archiveUnit(int $unitId): void
    {
        $unit = $this->property->units()->findOrFail($unitId);

        if (! $unit->archive()) {
            Flux::toast(__('units.cannot_archive'), variant: 'danger');

            return;
        }

        $this->refreshProperty();
        Flux::toast(__('units.archived_message'));
    }

    public function restoreUnit(int $unitId): void
    {
        $unit = $this->property->units()->findOrFail($unitId);
        $unit->restore();

        $this->refreshProperty();
        Flux::toast(__('units.restored_message'));
    }

    public function render(): View
    {
        $units = $this->property->units;

        return view('livewire.properties.show', [
            'units' => $units,
            'occupiedUnits' => $units->filter(fn (Unit $unit): bool => $unit->status === UnitStatus::Occupied)->count(),
            'vacantUnits' => $units->filter(fn (Unit $unit): bool => $unit->status === UnitStatus::Vacant)->count(),
            'monthlyRentCentimes' => $this->property->occupiedMonthlyRentCentimes(),
        ]);
    }

    private function refreshProperty(): void
    {
        $this->property->refresh();
        $this->loadUnits();
    }

    private function loadUnits(): void
    {
        $this->property->load([
            'documents',
            'units' => fn (HasMany $query) => $query
                ->with(['currentContract.tenant'])
                ->orderBy('name'),
        ]);
    }
}
