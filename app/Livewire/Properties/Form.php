<?php

namespace App\Livewire\Properties;

use App\Enums\PropertyType;
use App\Models\Property;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Form extends Component
{
    public ?Property $property = null;

    public string $name = '';

    public string $type = '';

    public string $address = '';

    public string $city = '';

    public string $postal_code = '';

    public string $description = '';

    public string $notes = '';

    public function mount(?Property $property = null): void
    {
        if ($property !== null) {
            $this->property = $property;
            $this->name = $property->name;
            $this->type = $property->type->value;
            $this->address = $property->address;
            $this->city = $property->city;
            $this->postal_code = $property->postal_code ?? '';
            $this->description = $property->description ?? '';
            $this->notes = $property->notes ?? '';

            return;
        }

        $this->type = PropertyType::Apartment->value;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::enum(PropertyType::class)],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function save(): void
    {
        /** @var array{name: string, type: string, address: string, city: string, postal_code: string|null, description: string|null, notes: string|null} $data */
        $data = $this->validate();

        if ($this->property !== null) {
            $this->property->update($data);
            Flux::toast(__('properties.updated'));
        } else {
            $this->property = Property::create($data);
            Flux::toast(__('properties.created'));
        }

        $this->redirect(route('properties.show', $this->property), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.properties.form', [
            'types' => PropertyType::options(),
        ]);
    }
}
