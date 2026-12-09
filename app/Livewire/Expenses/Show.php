<?php

namespace App\Livewire\Expenses;

use App\Models\AuditLog;
use App\Models\Expense;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Component;

class Show extends Component
{
    public Expense $expense;

    public function mount(Expense $expense): void
    {
        $this->expense = $expense;
        $this->loadRelations();
    }

    public function archive(): void
    {
        $this->expense->archive();

        AuditLog::record('expense.archived', $this->expense, null, [
            'description' => $this->expense->description,
        ]);

        Flux::toast(__('expenses.expense_archived'));

        $this->redirect(route('expenses.index'), navigate: true);
    }

    public function restore(): void
    {
        $this->expense->restore();

        AuditLog::record('expense.restored', $this->expense, null, [
            'description' => $this->expense->description,
        ]);

        $this->expense->refresh();
        $this->loadRelations();

        Flux::toast(__('expenses.expense_restored'));
    }

    public function render(): View
    {
        return view('livewire.expenses.show', [
            'auditLogs' => $this->auditLogs(),
        ]);
    }

    /**
     * @return Collection<int, AuditLog>
     */
    private function auditLogs(): Collection
    {
        return AuditLog::query()
            ->where('auditable_type', Expense::class)
            ->where('auditable_id', $this->expense->id)
            ->with('user')
            ->latest()
            ->limit(50)
            ->get();
    }

    private function loadRelations(): void
    {
        $this->expense->load(['category', 'property', 'unit.property', 'documents']);
    }
}
