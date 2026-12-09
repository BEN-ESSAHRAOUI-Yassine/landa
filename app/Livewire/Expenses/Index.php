<?php

namespace App\Livewire\Expenses;

use App\Models\AuditLog;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Property;
use Flux\Flux;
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
    public string $category = '';

    #[Url(except: '')]
    public string $payment = '';

    #[Url(except: '')]
    public string $amount = '';

    #[Url(except: '')]
    public string $property = '';

    #[Url(except: '')]
    public string $month = '';

    #[Url(except: 'active')]
    public string $state = 'active';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'category', 'payment', 'amount', 'property', 'month', 'state');
        $this->state = 'active';
        $this->resetPage();
    }

    public function archive(int $expenseId): void
    {
        $expense = Expense::query()->findOrFail($expenseId);
        $expense->archive();

        AuditLog::record('expense.archived', $expense, null, [
            'description' => $expense->description,
        ]);

        Flux::toast(__('expenses.expense_archived'));
    }

    public function restore(int $expenseId): void
    {
        $expense = Expense::query()->findOrFail($expenseId);
        $expense->restore();

        AuditLog::record('expense.restored', $expense, null, [
            'description' => $expense->description,
        ]);

        Flux::toast(__('expenses.expense_restored'));
    }

    public function render(): View
    {
        $base = $this->filteredQuery();

        $expenses = (clone $base)
            ->with(['category', 'property', 'unit.property'])
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->paginate(15);

        return view('livewire.expenses.index', [
            'expenses' => $expenses,
            'categories' => ExpenseCategory::query()->orderBy('name')->get(),
            'properties' => Property::query()->active()->orderBy('name')->get(),
            'paidTotal' => (int) (clone $base)->knownAmount()->paid()->sum('amount_centimes'),
            'unpaidTotal' => (int) (clone $base)->knownAmount()->unpaid()->sum('amount_centimes'),
            'unknownCount' => (clone $base)->unknownAmount()->count(),
            'paidCount' => (clone $base)->paid()->count(),
            'unpaidCount' => (clone $base)->unpaid()->count(),
        ]);
    }

    /**
     * @return Builder<Expense>
     */
    private function filteredQuery(): Builder
    {
        $month = $this->monthStart();

        return Expense::query()
            ->when($this->search !== '', function (Builder $query): void {
                $needle = '%'.$this->search.'%';

                $query->where(function (Builder $query) use ($needle): void {
                    $query->where('description', 'like', $needle)
                        ->orWhere('payment_reference', 'like', $needle)
                        ->orWhere('notes', 'like', $needle)
                        ->orWhereHas('category', fn (Builder $query) => $query
                            ->where('name', 'like', $needle))
                        ->orWhereHas('property', fn (Builder $query) => $query
                            ->where('name', 'like', $needle))
                        ->orWhereHas('unit', fn (Builder $query) => $query
                            ->where('name', 'like', $needle));
                });
            })
            ->when(ctype_digit($this->category), fn (Builder $query) => $query
                ->where('expense_category_id', (int) $this->category))
            ->when($this->payment === 'paid', fn (Builder $query) => $query->paid())
            ->when($this->payment === 'unpaid', fn (Builder $query) => $query->unpaid())
            ->when($this->amount === 'known', fn (Builder $query) => $query->knownAmount())
            ->when($this->amount === 'unknown', fn (Builder $query) => $query->unknownAmount())
            ->when(ctype_digit($this->property), fn (Builder $query) => $query
                ->where('property_id', (int) $this->property))
            ->when($month !== null, fn (Builder $query) => $query
                ->whereBetween('expense_date', [
                    $month->copy()->startOfMonth()->toDateString(),
                    $month->copy()->endOfMonth()->toDateString(),
                ]))
            ->when($this->state === 'active', fn (Builder $query) => $query->active())
            ->when($this->state === 'archived', fn (Builder $query) => $query->archived());
    }

    private function monthStart(): ?Carbon
    {
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->month) !== 1) {
            return null;
        }

        return Carbon::createFromFormat('Y-m-d', $this->month.'-01')->startOfMonth();
    }
}
