<?php

namespace App\Livewire\Utilities\Meters;

use App\Enums\UtilityMeterStatus;
use App\Enums\UtilityType;
use App\Models\Property;
use App\Models\UtilityMeter;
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
    public string $status = '';

    #[Url(except: '')]
    public string $property = '';

    public string $type = 'electricity';

    public function mount(?string $type = null): void
    {
        $this->type = $type ?? (request()->routeIs('water.*')
            ? UtilityType::Water->value
            : UtilityType::Electricity->value);
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'status', 'property');
        $this->resetPage();
    }

    public function render(): View
    {
        $type = UtilityType::from($this->type);

        $meters = UtilityMeter::query()
            ->where('utility_type', $type)
            ->with(['property', 'units.property'])
            ->when($this->search !== '', function (Builder $query): void {
                $needle = '%'.$this->search.'%';

                $query->where(function (Builder $query) use ($needle): void {
                    $query->where('identifier', 'like', $needle)
                        ->orWhere('description', 'like', $needle)
                        ->orWhereHas('property', fn (Builder $query) => $query->where('name', 'like', $needle))
                        ->orWhereHas('units', fn (Builder $query) => $query->where('name', 'like', $needle));
                });
            })
            ->when($this->status !== '', fn (Builder $query) => $query->where('status', $this->status))
            ->when(ctype_digit($this->property), fn (Builder $query) => $query
                ->where('property_id', (int) $this->property))
            ->orderBy('identifier')
            ->paginate(15);

        return view('livewire.utilities.meters.index', [
            'meters' => $meters,
            'utilityType' => $type,
            'statuses' => UtilityMeterStatus::options(),
            'properties' => Property::query()->active()->orderBy('name')->get(),
        ]);
    }
}
