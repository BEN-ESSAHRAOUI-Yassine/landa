<?php

namespace App\Livewire\Tenants;

use App\Models\Tenant;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Form extends Component
{
    public ?Tenant $tenant = null;

    public string $full_name = '';

    public string $phone = '';

    public string $email = '';

    public string $national_id = '';

    public string $contact_address = '';

    public string $notes = '';

    public function mount(?Tenant $tenant = null): void
    {
        if ($tenant === null) {
            return;
        }

        $this->tenant = $tenant;
        $this->full_name = $tenant->full_name;
        $this->phone = $tenant->phone;
        $this->email = $tenant->email ?? '';
        $this->national_id = $tenant->national_id ?? '';
        $this->contact_address = $tenant->contact_address ?? '';
        $this->notes = $tenant->notes ?? '';
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:190'],
            'national_id' => ['nullable', 'string', 'max:40'],
            'contact_address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function save(): void
    {
        /** @var array{full_name: string, phone: string, email: string|null, national_id: string|null, contact_address: string|null, notes: string|null} $data */
        $data = $this->validate();

        if ($this->tenant !== null) {
            $this->tenant->update($data);
            Flux::toast(__('tenants.updated'));
        } else {
            $this->tenant = Tenant::create($data);
            Flux::toast(__('tenants.created'));
        }

        $this->redirect(route('tenants.show', $this->tenant), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.tenants.form');
    }
}
