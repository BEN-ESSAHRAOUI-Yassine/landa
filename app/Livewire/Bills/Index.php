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

    public function updated(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'category', 'property', 'amount', 'state');
        $this->state = 'active';
        $this->resetPage();
    }

    public function render(): View
    {
        $base = $this->filteredQuery();

        $bills = (clone $base)
            ->with(['category', 'property', 'unit.property', 'allocations'])
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->paginate(15);

        $all = (clone $base)->with('allocations')->get();

        return view('livewire.bills.index', [
            'bills' => $bills,
            'categories' => BillCategory::query()->orderBy('name')->get(),
            'properties' => Property::query()->active()->orderBy('name')->get(),
            'knownTotal' => (int) $all->whereNotNull('amount')->sum('amount'),
            'unknownCount' => $all->whereNull('amount')->count(),
            'allocatedTotal' => (int) $all->sum(fn (Bill $bill): int => (int) $bill->allocations->sum('amount')),
            'hasFilters' => $this->search !== '' || $this->category !== '' || $this->property !== '' || $this->amount !== '' || $this->state !== 'active',
        ]);
    }

    /**
     * @return Builder<Bill>
     */
    private function filteredQuery(): Builder
    {
        return Bill::query()
            ->when($this->search !== '', function (Builder $query): void {
                $needle = '%'.$this->search.'%';
                $query->where(function (Builder $query) use ($needle): void {
                    $query->where('title', 'like', $needle)
                        ->orWhere('supplier', 'like', $needle)
                        ->orWhere('description', 'like', $needle)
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
