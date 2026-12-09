<?php

namespace App\Livewire\Utilities\Meters;

use App\Enums\UtilityMeterStatus;
use App\Enums\UtilityType;
use App\Models\Property;
use App\Models\Unit;
use App\Models\UtilityMeter;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Form extends Component
{
    public ?int $meterId = null;

    public string $type = 'electricity';

    public string $identifier = '';

    public string $description = '';

    public string $installed_on = '';

    public string $status = 'active';

    public string $propertyId = '';

    public string $unitId = '';

    public string $notes = '';

    public function mount(?UtilityMeter $meter = null): void
    {
        if ($meter !== null) {
            $this->meterId = $meter->id;
            $this->type = $meter->utility_type->value;
            $this->identifier = $meter->identifier;
            $this->description = $meter->description ?? '';
            $this->installed_on = $meter->installed_on?->toDateString() ?? '';
            $this->status = $meter->status->value;
            $this->propertyId = (string) ($meter->property_id ?? '');
            $this->unitId = (string) ($meter->unit_id ?? '');
            $this->notes = $meter->notes ?? '';

            return;
        }

        $this->type = request()->routeIs('water.*')
            ? UtilityType::Water->value
            : UtilityType::Electricity->value;

        $unitId = request()->query('unit');

        if (is_numeric($unitId)) {
            $unit = Unit::query()->find((int) $unitId);

            if ($unit !== null) {
                $this->unitId = (string) $unit->id;
                $this->propertyId = (string) $unit->property_id;
            }
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'identifier' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
            'installed_on' => ['nullable', 'date'],
            'status' => ['required', Rule::enum(UtilityMeterStatus::class)],
            'propertyId' => ['nullable', 'integer', 'exists:properties,id'],
            'unitId' => ['nullable', 'integer', 'exists:units,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function updatedPropertyId(): void
    {
        $this->unitId = '';
    }

    public function updatedUnitId(): void
    {
        if (! ctype_digit($this->unitId)) {
            return;
        }

        $unit = Unit::query()->find((int) $this->unitId);

        if ($unit !== null) {
            $this->propertyId = (string) $unit->property_id;
        }
    }

    public function save(): void
    {
        $data = $this->validate();

        if ($this->propertyId === '' && $this->unitId === '') {
            $this->addError('propertyId', __('utilities.meter_location_required'));

            return;
        }

        if ($this->unitId !== '') {
            $unit = Unit::query()->findOrFail((int) $this->unitId);

            if ($this->propertyId !== '' && (int) $this->propertyId !== $unit->property_id) {
                $this->addError('unitId', __('utilities.unit_property_mismatch'));

                return;
            }

            $this->propertyId = (string) $unit->property_id;
        }

        $payload = [
            'utility_type' => UtilityType::from($this->type),
            'identifier' => $data['identifier'],
            'description' => $this->description !== '' ? $this->description : null,
            'installed_on' => $this->installed_on !== '' ? $this->installed_on : null,
            'status' => UtilityMeterStatus::from($this->status),
            'property_id' => (int) $this->propertyId,
            'unit_id' => $this->unitId !== '' ? (int) $this->unitId : null,
            'notes' => $this->notes !== '' ? $this->notes : null,
        ];

        if ($this->meterId !== null) {
            $meter = UtilityMeter::query()->findOrFail($this->meterId);
            $meter->update($payload);
            Flux::toast(__('utilities.meter_updated'));

            $this->redirect(route($meter->utility_type->value.'.meters.show', $meter), navigate: true);

            return;
        }

        $meter = UtilityMeter::query()->create($payload);
        Flux::toast(__('utilities.meter_created'));

        $this->redirect(route($meter->utility_type->value.'.meters.show', $meter), navigate: true);
    }

    public function render(): View
    {
        $type = UtilityType::from($this->type);

        $units = Unit::query()
            ->with('property')
            ->when(ctype_digit($this->propertyId), fn ($query) => $query
                ->where('property_id', (int) $this->propertyId))
            ->orderBy('name')
            ->get();

        return view('livewire.utilities.meters.form', [
            'utilityType' => $type,
            'properties' => Property::query()->active()->orderBy('name')->get(),
            'units' => $units,
            'statuses' => UtilityMeterStatus::options(),
        ]);
    }
}
