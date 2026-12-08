<?php

namespace App\Livewire\Properties;

use App\Enums\PropertyType;
use App\Enums\UnitStatus;
use App\Models\Property;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $type = '';

    #[Url(except: 'active')]
    public string $status = 'active';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function archive(int $propertyId): void
    {
        $property = Property::findOrFail($propertyId);

        if (! $property->archive()) {
            Flux::toast(__('properties.cannot_archive'), variant: 'danger');

            return;
        }

        Flux::toast(__('properties.archived_message'));
    }

    public function restore(int $propertyId): void
    {
        Property::findOrFail($propertyId)->restore();

        Flux::toast(__('properties.restored_message'));
    }

    public function render(): View
    {
        $properties = Property::query()
            ->when($this->search !== '', function (Builder $query): void {
                $needle = '%'.$this->search.'%';

                $query->where(function (Builder $query) use ($needle): void {
                    $query->where('name', 'like', $needle)
                        ->orWhere('address', 'like', $needle)
                        ->orWhere('city', 'like', $needle);
                });
            })
            ->when($this->type !== '', fn (Builder $query) => $query->where('type', $this->type))
            ->when($this->status === 'active', fn (Builder $query) => $query->active())
            ->when($this->status === 'archived', fn (Builder $query) => $query->archived())
            ->withCount([
                'units',
                'units as occupied_units_count' => fn (Builder $query) => $query->where('status', UnitStatus::Occupied),
            ])
            ->orderBy('name')
            ->paginate(12);

        return view('livewire.properties.index', [
            'properties' => $properties,
            'types' => PropertyType::options(),
        ]);
    }
}
