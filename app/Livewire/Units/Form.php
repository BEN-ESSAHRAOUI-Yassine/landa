<?php

namespace App\Livewire\Units;

use App\Models\Property;
use App\Models\Unit;
use App\Support\Money;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Form extends Component
{
    public ?int $propertyId = null;

    public ?int $unitId = null;

    public string $name = '';

    public string $floor = '';

    public string $monthly_rent = '';

    public string $description = '';

    public string $notes = '';

    public function mount(?Property $property = null, ?Unit $unit = null): void
    {
        if ($unit !== null) {
            $this->propertyId = $unit->property_id;
            $this->unitId = $unit->id;
            $this->name = $unit->name;
            $this->floor = $unit->floor ?? '';
            $this->monthly_rent = $unit->monthly_rent_centimes !== null
                ? Money::fromCentimes($unit->monthly_rent_centimes)->format(false)
                : '';
            $this->description = $unit->description ?? '';
            $this->notes = $unit->notes ?? '';

            return;
        }

        abort_if($property === null, 404);

        $this->propertyId = $property->id;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('units', 'name')
                    ->where(fn ($query) => $query->where('property_id', $this->propertyId))
                    ->ignore($this->unitId),
            ],
            'floor' => ['nullable', 'string', 'max:20'],
            'monthly_rent' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function save(): void
    {
        $data = $this->validate();

        $monthlyRentCentimes = null;

        if ($this->monthly_rent !== '') {
            $amount = Money::tryFromMajorUnits($this->monthly_rent);

            if ($amount === null || $amount->isNegative()) {
                $this->addError('monthly_rent', __('validation.numeric', [
                    'attribute' => __('units.monthly_rent'),
                ]));

                return;
            }

            $monthlyRentCentimes = $amount->centimes;
        }

        $payload = [
            'name' => $data['name'],
            'floor' => $data['floor'] ?: null,
            'monthly_rent_centimes' => $monthlyRentCentimes,
            'description' => $data['description'] ?: null,
            'notes' => $data['notes'] ?: null,
        ];

        if ($this->unitId !== null) {
            Unit::findOrFail($this->unitId)->update($payload);
            Flux::toast(__('units.updated'));
        } else {
            Property::findOrFail($this->propertyId)->units()->create($payload);
            Flux::toast(__('units.created'));
        }

        $this->redirect(route('properties.show', $this->propertyId), navigate: true);
    }

    public function render(): View
    {
        $property = Property::findOrFail($this->propertyId);

        return view('livewire.units.form', [
            'property' => $property,
        ]);
    }
}
