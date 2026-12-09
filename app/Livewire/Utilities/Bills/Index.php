<?php

namespace App\Livewire\Utilities\Bills;

use App\Enums\UtilityBillStatus;
use App\Enums\UtilityPaymentStatus;
use App\Enums\UtilityType;
use App\Models\Property;
use App\Models\UtilityBill;
use App\Models\UtilityPayment;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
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

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $property = '';

    #[Url(except: '')]
    public string $month = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'type', 'status', 'property', 'month');
        $this->resetPage();
    }

    public function render(): View
    {
        $base = $this->filteredQuery();

        $bills = (clone $base)
            ->with(['property', 'unit.property', 'meter'])
            ->orderByDesc('due_date')
            ->orderByDesc('id')
            ->paginate(15);

        $known = (clone $base)->whereNotNull('amount_centimes');

        return view('livewire.utilities.bills.index', [
            'bills' => $bills,
            'types' => UtilityType::options(),
            'statuses' => UtilityBillStatus::options(),
            'properties' => Property::query()->active()->orderBy('name')->get(),
            'expectedTotal' => (int) (clone $known)->sum('amount_centimes'),
            'paidTotal' => $this->paidTotal($base),
            'unknownCount' => (clone $base)->whereNull('amount_centimes')->count(),
        ]);
    }

    /**
     * @return Builder<UtilityBill>
     */
    private function filteredQuery(): Builder
    {
        $month = $this->monthStart();

        return UtilityBill::query()
            ->when($this->search !== '', function (Builder $query): void {
                $needle = '%'.$this->search.'%';

                $query->where(function (Builder $query) use ($needle): void {
                    $query->where('invoice_number', 'like', $needle)
                        ->orWhereHas('property', fn (Builder $query) => $query->where('name', 'like', $needle))
                        ->orWhereHas('unit', fn (Builder $query) => $query->where('name', 'like', $needle))
                        ->orWhereHas('meter', fn (Builder $query) => $query->where('identifier', 'like', $needle));
                });
            })
            ->when($this->type !== '', fn (Builder $query) => $query->where('utility_type', $this->type))
            ->when($this->status !== '', fn (Builder $query) => $query->withStatus($this->status))
            ->when(ctype_digit($this->property), fn (Builder $query) => $query
                ->where('property_id', (int) $this->property))
            ->when($month !== null, fn (Builder $query) => $query->forMonth($month));
    }

    /**
     * @param  Builder<UtilityBill>  $base
     */
    private function paidTotal(Builder $base): int
    {
        $billIds = (clone $base)->select('id');

        return (int) UtilityPayment::query()
            ->where('status', UtilityPaymentStatus::Valid)
            ->whereIn('utility_bill_id', $billIds)
            ->sum('amount_centimes');
    }

    private function monthStart(): ?Carbon
    {
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->month) !== 1) {
            return null;
        }

        return Carbon::createFromFormat('Y-m-d', $this->month.'-01')->startOfMonth();
    }
}
