<?php

namespace App\Livewire\Contracts;

use App\Enums\ContractStatus;
use App\Models\RentalContract;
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

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $contracts = RentalContract::query()
            ->when($this->search !== '', function (Builder $query): void {
                $needle = '%'.$this->search.'%';

                $query->where(function (Builder $query) use ($needle): void {
                    $query->whereHas('tenant', fn (Builder $query) => $query
                        ->where('full_name', 'like', $needle)
                        ->orWhere('phone', 'like', $needle))
                        ->orWhereHas('unit', fn (Builder $query) => $query->where('name', 'like', $needle))
                        ->orWhereHas('unit.property', fn (Builder $query) => $query->where('name', 'like', $needle));
                });
            })
            ->when($this->status !== '', fn (Builder $query) => $query->where('status', $this->status))
            ->with(['unit.property', 'tenant'])
            ->orderByDesc('start_date')
            ->paginate(15);

        return view('livewire.contracts.index', [
            'contracts' => $contracts,
            'statuses' => ContractStatus::options(),
        ]);
    }
}
