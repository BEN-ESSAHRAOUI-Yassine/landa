<?php

namespace App\Livewire\Payments;

use App\Enums\TenantPaymentStatus;
use App\Models\Tenant;
use App\Models\TenantPayment;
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
    public string $tenant = '';

    #[Url(except: '')]
    public string $month = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'tenant', 'month');
        $this->resetPage();
    }

    public function render(): View
    {
        $base = $this->filteredQuery();

        $payments = (clone $base)
            ->with(['tenant', 'contract.unit.property', 'components'])
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->paginate(15);

        $all = (clone $base)->with('components')->get();

        return view('livewire.payments.index', [
            'payments' => $payments,
            'tenants' => Tenant::query()->orderBy('full_name')->get(),
            'totalReceived' => (int) $all
                ->filter(fn (TenantPayment $payment): bool => $payment->status === TenantPaymentStatus::Valid)
                ->sum('amount'),
            'paymentCount' => $all->count(),
            'unclassifiedCount' => $all->filter(fn (TenantPayment $payment): bool => $payment->components->isEmpty())->count(),
            'hasFilters' => $this->search !== '' || $this->tenant !== '' || $this->month !== '',
        ]);
    }

    /**
     * @return Builder<TenantPayment>
     */
    private function filteredQuery(): Builder
    {
        return TenantPayment::query()
            ->when($this->search !== '', function (Builder $query): void {
                $needle = '%'.$this->search.'%';
                $query->where(function (Builder $query) use ($needle): void {
                    $query->where('reference', 'like', $needle)
                        ->orWhere('notes', 'like', $needle)
                        ->orWhereHas('tenant', fn (Builder $query) => $query->where('full_name', 'like', $needle));
                });
            })
            ->when(ctype_digit($this->tenant), fn (Builder $query) => $query
                ->where('tenant_id', (int) $this->tenant))
            ->when($this->month !== '', function (Builder $query): void {
                if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->month) === 1) {
                    $query->whereYear('payment_date', substr($this->month, 0, 4))
                        ->whereMonth('payment_date', substr($this->month, 5, 2));
                }
            });
    }
}
