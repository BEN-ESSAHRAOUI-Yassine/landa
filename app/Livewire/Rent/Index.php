<?php

namespace App\Livewire\Rent;

use App\Enums\RentChargeStatus;
use App\Models\RentalContract;
use App\Models\RentCharge;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

class Index extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $month = '';

    #[Url(except: '')]
    public string $contract = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'status', 'month', 'contract');
        $this->resetPage();
    }

    public function render(): View
    {
        $month = $this->monthStart();

        $charges = RentCharge::query()
            ->with([
                'validPayments',
                'payments',
                'contract.unit.property',
                'contract.tenant',
            ])
            ->when($this->search !== '', function (Builder $query): void {
                $needle = '%'.$this->search.'%';

                $query->where(function (Builder $query) use ($needle): void {
                    $query->whereHas('contract.tenant', fn (Builder $query) => $query
                        ->where('full_name', 'like', $needle)
                        ->orWhere('phone', 'like', $needle))
                        ->orWhereHas('contract.unit', fn (Builder $query) => $query->where('name', 'like', $needle))
                        ->orWhereHas('contract.unit.property', fn (Builder $query) => $query->where('name', 'like', $needle));
                });
            })
            ->when($this->status !== '', fn (Builder $query) => $query->withStatus($this->status))
            ->when($month !== null, fn (Builder $query) => $query->whereBetween('billing_month', [
                $month->toDateString(),
                $month->copy()->endOfMonth()->toDateString(),
            ]))
            ->when($this->contractId() !== null, fn (Builder $query) => $query
                ->where('rental_contract_id', $this->contractId()))
            ->orderByDesc('billing_month')
            ->orderByDesc('id')
            ->paginate(15);

        return view('livewire.rent.index', [
            'charges' => $charges,
            'statuses' => RentChargeStatus::options(),
            'filteredContract' => $this->filteredContract(),
        ]);
    }

    private function monthStart(): ?Carbon
    {
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->month) !== 1) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $this->month.'-01')->startOfMonth();
        } catch (Throwable) {
            return null;
        }
    }

    private function contractId(): ?int
    {
        return ctype_digit($this->contract) ? (int) $this->contract : null;
    }

    private function filteredContract(): ?RentalContract
    {
        $id = $this->contractId();

        if ($id === null) {
            return null;
        }

        return RentalContract::query()
            ->with(['unit.property', 'tenant'])
            ->find($id);
    }
}
