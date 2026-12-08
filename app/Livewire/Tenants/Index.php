<?php

namespace App\Livewire\Tenants;

use App\Models\Tenant;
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

    #[Url(except: 'active')]
    public string $status = 'active';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function archive(int $tenantId): void
    {
        $tenant = Tenant::findOrFail($tenantId);

        if (! $tenant->archive()) {
            Flux::toast(__('tenants.cannot_archive'), variant: 'danger');

            return;
        }

        Flux::toast(__('tenants.archived_message'));
    }

    public function restore(int $tenantId): void
    {
        Tenant::findOrFail($tenantId)->restore();

        Flux::toast(__('tenants.restored_message'));
    }

    public function render(): View
    {
        $tenants = Tenant::query()
            ->when($this->search !== '', function (Builder $query): void {
                $needle = '%'.$this->search.'%';

                $query->where(function (Builder $query) use ($needle): void {
                    $query->where('full_name', 'like', $needle)
                        ->orWhere('phone', 'like', $needle)
                        ->orWhere('email', 'like', $needle);
                });
            })
            ->when($this->status === 'active', fn (Builder $query) => $query->active())
            ->when($this->status === 'archived', fn (Builder $query) => $query->archived())
            ->withCount('contracts')
            ->orderBy('full_name')
            ->paginate(12);

        return view('livewire.tenants.index', [
            'tenants' => $tenants,
        ]);
    }
}
