<?php

namespace App\Livewire\Bills;

use App\Models\Bill;
use App\Models\BillCategory;
use App\Models\Property;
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
    public string $category = '';

    #[Url(except: '')]
    public string $property = '';

    #[Url(except: '')]
    public string $amount = '';

    #[Url(except: 'active')]
    public string $state = 'active';

    #[Url(except: 'all')]
    public string $calculation = 'all';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'category', 'property', 'amount', 'state', 'calculation');
        $this->state = 'active';
        $this->calculation = 'all';
        $this->resetPage();
    }

    public function render(): View
    {
        $bills = $this->filteredQuery()
            ->with(['category', 'property', 'unit.property', 'allocations'])
            ->orderByDesc('billing_period')
            ->orderByDesc('id')
            ->paginate(15);

        $counted = (clone $this->baseQuery())->counted()->with('allocations')->get();
        $excluded = (clone $this->baseQuery())->excludedFromCalculations()->get();

        return view('livewire.bills.index', [
            'bills' => $bills,
            'categories' => BillCategory::query()->orderBy('name')->get(),
            'properties' => Property::query()->active()->orderBy('name')->get(),
            'knownTotal' => (int) $counted->whereNotNull('amount')->sum('amount'),
            'unknownCount' => $counted->whereNull('amount')->count(),
            'allocatedTotal' => (int) $counted->sum(fn (Bill $bill): int => (int) $bill->allocations->sum('amount')),
            'excludedTotal' => (int) $excluded->whereNotNull('amount')->sum('amount'),
            'excludedCount' => $excluded->count(),
            'hasFilters' => $this->search !== '' || $this->category !== '' || $this->property !== '' || $this->amount !== '' || $this->state !== 'active' || $this->calculation !== 'all',
        ]);
    }

    /**
     * @return Builder<Bill>
     */
    private function filteredQuery(): Builder
    {
        return $this->baseQuery()
            ->when($this->calculation === 'counted', fn (Builder $query) => $query->counted())
            ->when($this->calculation === 'excluded', fn (Builder $query) => $query->excludedFromCalculations());
    }

    /**
     * @return Builder<Bill>
     */
    private function baseQuery(): Builder
    {
        return Bill::query()
            ->when($this->search !== '', function (Builder $query): void {
                $needle = '%'.$this->search.'%';
                $query->where(function (Builder $query) use ($needle): void {
                    $query->where('title', 'like', $needle)
                        ->orWhere('supplier', 'like', $needle)
                        ->orWhere('description', 'like', $needle)
                        ->orWhere('billing_period', 'like', $needle)
                        ->orWhereHas('property', fn (Builder $query) => $query->where('name', 'like', $needle));
                });
            })
            ->when(ctype_digit($this->category), fn (Builder $query) => $query
                ->where('bill_category_id', (int) $this->category))
            ->when(ctype_digit($this->property), fn (Builder $query) => $query
                ->forProperty((int) $this->property))
            ->when($this->amount === 'known', fn (Builder $query) => $query->whereNotNull('amount'))
            ->when($this->amount === 'unknown', fn (Builder $query) => $query->unknownAmount())
            ->when($this->state === 'active', fn (Builder $query) => $query->active())
            ->when($this->state === 'archived', fn (Builder $query) => $query->whereNotNull('archived_at'));
    }
}
