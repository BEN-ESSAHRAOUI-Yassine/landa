<?php

namespace App\Livewire\Tenants;

use App\Models\Tenant;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Show extends Component
{
    public Tenant $tenant;

    public function mount(Tenant $tenant): void
    {
        $this->tenant = $tenant;
        $this->loadContracts();
    }

    public function archive(): void
    {
        if (! $this->tenant->archive()) {
            Flux::toast(__('tenants.cannot_archive'), variant: 'danger');

            return;
        }

        $this->refreshTenant();
        Flux::toast(__('tenants.archived_message'));
    }

    public function restore(): void
    {
        $this->tenant->restore();
        $this->refreshTenant();
        Flux::toast(__('tenants.restored_message'));
    }

    public function render(): View
    {
        return view('livewire.tenants.show', [
            'contracts' => $this->tenant->contracts,
            'payments' => $this->tenant->payments()->with('components')->orderByDesc('payment_date')->limit(20)->get(),
            'allocations' => $this->tenant->billAllocations()->with('bill')->get(),
        ]);
    }

    private function refreshTenant(): void
    {
        $this->tenant->refresh();
        $this->loadContracts();
    }

    private function loadContracts(): void
    {
        $this->tenant->load([
            'contracts' => fn ($query) => $query
                ->with(['unit.property'])
                ->orderByDesc('start_date'),
        ]);
    }
}
