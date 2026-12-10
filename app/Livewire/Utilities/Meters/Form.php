<?php

namespace App\Livewire\Utilities\Meters;

use App\Enums\UtilityMeterStatus;
use App\Enums\UtilityType;
use App\Models\Property;
use App\Models\Unit;
use App\Models\UtilityMeter;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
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

    /** @var array<int, string> */
    public array $unitIds = [];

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
            $this->unitIds = $meter->units()->orderBy('name')->pluck('units.id')
                ->map(fn (int $id): string => (string) $id)
                ->all();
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
                $this->unitIds = [(string) $unit->id];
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
            'unitIds' => ['array'],
            'unitIds.*' => ['integer', 'distinct', 'exists:units,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function updatedPropertyId(): void
    {
        $this->unitIds = [];
    }

    public function updatedUnitIds(): void
    {
        $unitIds = $this->normalizedUnitIds();

        if ($unitIds === []) {
            return;
        }

        $propertyIds = Unit::query()->whereIn('id', $unitIds)->pluck('property_id')->unique();

        if ($propertyIds->count() === 1) {
            $this->propertyId = (string) $propertyIds->first();
        }
    }

    public function save(): void
    {
        $data = $this->validate();
        $unitIds = $this->normalizedUnitIds();
        $units = Unit::query()->whereIn('id', $unitIds)->get(['id', 'property_id']);

        if ($units->isNotEmpty()) {
            $propertyIds = $units->pluck('property_id')->unique();

            if ($propertyIds->count() > 1) {
                $this->addError('unitIds', __('utilities.units_same_property'));

                return;
            }

            if ($this->propertyId !== '' && (int) $this->propertyId !== (int) $propertyIds->first()) {
                $this->addError('unitIds', __('utilities.unit_property_mismatch'));

                return;
            }

            $this->propertyId = (string) $propertyIds->first();
        } elseif ($this->propertyId === '') {
            $this->addError('propertyId', __('utilities.meter_location_required'));

            return;
        }

        $payload = [
            'utility_type' => UtilityType::from($this->type),
            'identifier' => $data['identifier'],
            'description' => $this->description !== '' ? $this->description : null,
            'installed_on' => $this->installed_on !== '' ? $this->installed_on : null,
            'status' => UtilityMeterStatus::from($this->status),
            'property_id' => (int) $this->propertyId,
            'notes' => $this->notes !== '' ? $this->notes : null,
        ];

        $meter = DB::transaction(function () use ($payload, $unitIds): UtilityMeter {
            if ($this->meterId !== null) {
                $meter = UtilityMeter::query()->findOrFail($this->meterId);
                $meter->update($payload);
            } else {
                $meter = UtilityMeter::query()->create($payload);
            }

            $meter->units()->sync($unitIds);

            return $meter;
        });

        Flux::toast($this->meterId !== null ? __('utilities.meter_updated') : __('utilities.meter_created'));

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

    /**
     * @return array<int, int>
     */
    private function normalizedUnitIds(): array
    {
        $unitIds = array_map('intval', $this->unitIds);

        return array_values(array_unique(array_filter($unitIds, fn (int $id): bool => $id > 0)));
    }
}
