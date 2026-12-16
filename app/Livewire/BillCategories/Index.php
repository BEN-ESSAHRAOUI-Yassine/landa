<?php

namespace App\Livewire\BillCategories;

use App\Enums\UtilityType;
use App\Models\AuditLog;
use App\Models\BillCategory;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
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

    public string $utilityType = '';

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
        $category = BillCategory::query()->findOrFail($categoryId);

        $this->editingId = $category->id;
        $this->name = $category->name;
        $this->description = $category->description ?? '';
        $utilityType = $category->getAttribute('utility_type');
        $this->utilityType = $utilityType instanceof UtilityType ? $utilityType->value : '';
        $this->icon = $category->icon ?? '';
        $this->color = $category->color ?? '';
        $this->resetErrorBag();
    }

    public function cancelEdit(): void
    {
        $this->reset('editingId', 'name', 'description', 'utilityType', 'icon', 'color');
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
                    $key = BillCategory::normalizeName((string) $value);
                    $exists = BillCategory::query()
                        ->where('name_key', $key)
                        ->when($this->editingId !== null, fn (Builder $query) => $query->whereKeyNot($this->editingId))
                        ->exists();

                    if ($exists) {
                        $fail(__('bills.category_duplicate'));
                    }
                },
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'utilityType' => ['nullable', Rule::enum(UtilityType::class)],
            'icon' => ['nullable', 'string', 'max:60'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);

        $payload = [
            'name' => $data['name'],
            'description' => $this->description !== '' ? $this->description : null,
            'utility_type' => $this->utilityType !== '' ? UtilityType::from($this->utilityType) : null,
            'icon' => $this->icon !== '' ? $this->icon : null,
            'color' => $this->color !== '' ? $this->color : null,
        ];

        if ($this->editingId !== null) {
            $category = BillCategory::query()->findOrFail($this->editingId);
            $category->update($payload);

            AuditLog::record('bill_category.updated', $category, null, ['name' => $category->name]);
            Flux::toast(__('bills.category_updated'));
        } else {
            $category = BillCategory::query()->create($payload);

            AuditLog::record('bill_category.created', $category, null, ['name' => $category->name]);
            Flux::toast(__('bills.category_created'));
        }

        $this->reset('editingId', 'name', 'description', 'utilityType', 'icon', 'color');
    }

    public function archive(int $categoryId): void
    {
        $category = BillCategory::query()->findOrFail($categoryId);
        $category->archive();

        AuditLog::record('bill_category.archived', $category, null, ['name' => $category->name]);
        Flux::toast(__('bills.category_archived'));
    }

    public function restore(int $categoryId): void
    {
        $category = BillCategory::query()->findOrFail($categoryId);
        $category->restore();

        AuditLog::record('bill_category.restored', $category, null, ['name' => $category->name]);
        Flux::toast(__('bills.category_restored'));
    }

    public function render(): View
    {
        return view('livewire.bill-categories.index', [
            'categories' => BillCategory::query()
                ->when($this->search !== '', function (Builder $query): void {
                    $needle = '%'.$this->search.'%';
                    $query->where(fn (Builder $query) => $query
                        ->where('name', 'like', $needle)
                        ->orWhere('description', 'like', $needle));
                })
                ->when($this->status === 'active', fn (Builder $query) => $query->active())
                ->when($this->status === 'archived', fn (Builder $query) => $query->archived())
                ->withCount('bills')
                ->orderByRaw('archived_at is not null')
                ->orderBy('name')
                ->get(),
            'utilityTypes' => UtilityType::options(),
        ]);
    }
}
