<?php

namespace App\Livewire\ExpenseCategories;

use App\Models\AuditLog;
use App\Models\ExpenseCategory;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;

class Index extends Component
{
    #[Url(except: '')]
    public string $search = '';

    #[Url(except: 'active')]
    public string $status = 'active';

    public ?int $editingId = null;

    public string $name = '';

    public string $description = '';

    public string $icon = '';

    public string $color = '';

    public function updatedSearch(): void
    {
        $this->editingId = null;
    }

    public function updatedStatus(): void
    {
        $this->editingId = null;
    }

    public function edit(int $categoryId): void
    {
        $category = ExpenseCategory::query()->findOrFail($categoryId);

        $this->editingId = $category->id;
        $this->name = $category->name;
        $this->description = $category->description ?? '';
        $this->icon = $category->icon ?? '';
        $this->color = $category->color ?? '';
        $this->resetErrorBag();
    }

    public function cancelEdit(): void
    {
        $this->reset('editingId', 'name', 'description', 'icon', 'color');
        $this->resetErrorBag();
    }

    public function save(): void
    {
        $this->name = trim($this->name);

        $data = $this->validate([
            'name' => [
                'required',
                'string',
                'max:80',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $key = ExpenseCategory::normalizeName((string) $value);
                    $exists = ExpenseCategory::query()
                        ->where('name_key', $key)
                        ->when($this->editingId !== null, fn (Builder $query) => $query
                            ->whereKeyNot($this->editingId))
                        ->exists();

                    if ($exists) {
                        $fail(__('expenses.category_duplicate'));
                    }
                },
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'icon' => ['nullable', 'string', 'max:60'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);

        $payload = [
            'name' => $data['name'],
            'description' => $this->description !== '' ? $this->description : null,
            'icon' => $this->icon !== '' ? $this->icon : null,
            'color' => $this->color !== '' ? $this->color : null,
        ];

        if ($this->editingId !== null) {
            $category = ExpenseCategory::query()->findOrFail($this->editingId);
            $category->update($payload);

            AuditLog::record('expense_category.updated', $category, null, [
                'name' => $category->name,
            ]);

            Flux::toast(__('expenses.category_updated'));
        } else {
            $category = ExpenseCategory::query()->create($payload);

            AuditLog::record('expense_category.created', $category, null, [
                'name' => $category->name,
            ]);

            Flux::toast(__('expenses.category_created'));
        }

        $this->reset('editingId', 'name', 'description', 'icon', 'color');
    }

    public function archive(int $categoryId): void
    {
        $category = ExpenseCategory::query()->findOrFail($categoryId);
        $category->archive();

        AuditLog::record('expense_category.archived', $category, null, [
            'name' => $category->name,
        ]);

        Flux::toast(__('expenses.category_archived'));
    }

    public function restore(int $categoryId): void
    {
        $category = ExpenseCategory::query()->findOrFail($categoryId);
        $category->restore();

        AuditLog::record('expense_category.restored', $category, null, [
            'name' => $category->name,
        ]);

        Flux::toast(__('expenses.category_restored'));
    }

    public function render(): View
    {
        $categories = ExpenseCategory::query()
            ->when($this->search !== '', function (Builder $query): void {
                $needle = '%'.$this->search.'%';

                $query->where(function (Builder $query) use ($needle): void {
                    $query->where('name', 'like', $needle)
                        ->orWhere('description', 'like', $needle);
                });
            })
            ->when($this->status === 'active', fn (Builder $query) => $query->active())
            ->when($this->status === 'archived', fn (Builder $query) => $query->archived())
            ->withCount('expenses')
            ->orderByRaw('archived_at is not null')
            ->orderBy('name')
            ->get();

        return view('livewire.expense-categories.index', [
            'categories' => $categories,
        ]);
    }
}
