<?php

namespace App\Livewire\Expenses;

use App\Enums\PaymentMethod;
use App\Models\AuditLog;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Property;
use App\Models\Unit;
use App\Support\Money;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Form extends Component
{
    public ?int $expenseId = null;

    public string $propertyId = '';

    public string $unitId = '';

    public string $categoryId = '';

    public string $description = '';

    public string $amount = '';

    public string $expense_date = '';

    public bool $is_paid = false;

    public string $payment_date = '';

    public string $payment_method = '';

    public string $payment_reference = '';

    public string $notes = '';

    public string $newCategoryName = '';

    public string $newCategoryDescription = '';

    public function mount(?Expense $expense = null): void
    {
        if ($expense !== null) {
            abort_if($expense->isArchived(), 403, __('expenses.not_editable'));

            $this->expenseId = $expense->id;
            $this->propertyId = (string) ($expense->property_id ?? '');
            $this->unitId = (string) ($expense->unit_id ?? '');
            $this->categoryId = (string) ($expense->expense_category_id ?? '');
            $this->description = $expense->description;
            $this->amount = $expense->amount_centimes !== null
                ? Money::fromCentimes($expense->amount_centimes)->format(false)
                : '';
            $this->expense_date = $expense->expense_date->toDateString();
            $this->is_paid = $expense->is_paid;
            $this->payment_date = $expense->payment_date?->toDateString() ?? '';
            $paymentMethod = $expense->getAttribute('payment_method');
            $this->payment_method = $paymentMethod instanceof PaymentMethod ? $paymentMethod->value : '';
            $this->payment_reference = $expense->payment_reference ?? '';
            $this->notes = $expense->notes ?? '';

            return;
        }

        $this->expense_date = today()->toDateString();

        $unitId = request()->query('unit');
        $propertyId = request()->query('property');
        $categoryId = request()->query('category');

        if (is_numeric($unitId)) {
            $unit = Unit::query()->find((int) $unitId);

            if ($unit !== null) {
                $this->unitId = (string) $unit->id;
                $this->propertyId = (string) $unit->property_id;
            }
        } elseif (is_numeric($propertyId)) {
            $this->propertyId = (string) (int) $propertyId;
        }

        if (is_numeric($categoryId)) {
            $this->categoryId = (string) (int) $categoryId;
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'propertyId' => ['nullable', 'integer', 'exists:properties,id'],
            'unitId' => ['nullable', 'integer', 'exists:units,id'],
            'categoryId' => ['nullable', 'integer', 'exists:expense_categories,id'],
            'description' => ['required', 'string', 'max:190'],
            'amount' => ['nullable', 'string', 'max:30'],
            'expense_date' => ['required', 'date'],
            'is_paid' => ['boolean'],
            'payment_date' => ['nullable', 'date'],
            'payment_method' => ['nullable', Rule::enum(PaymentMethod::class)],
            'payment_reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function updatedPropertyId(): void
    {
        $this->unitId = '';
    }

    public function updatedUnitId(): void
    {
        if (! ctype_digit($this->unitId)) {
            return;
        }

        $unit = Unit::query()->find((int) $this->unitId);

        if ($unit !== null) {
            $this->propertyId = (string) $unit->property_id;
        }
    }

    public function createCategory(): void
    {
        $this->newCategoryName = trim($this->newCategoryName);

        $data = $this->validate([
            'newCategoryName' => [
                'required',
                'string',
                'max:80',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $key = ExpenseCategory::normalizeName((string) $value);

                    if (ExpenseCategory::query()->where('name_key', $key)->exists()) {
                        $fail(__('expenses.category_duplicate'));
                    }
                },
            ],
            'newCategoryDescription' => ['nullable', 'string', 'max:255'],
        ]);

        $category = ExpenseCategory::query()->create([
            'name' => $data['newCategoryName'],
            'description' => $this->newCategoryDescription !== '' ? $this->newCategoryDescription : null,
        ]);

        AuditLog::record('expense_category.created', $category, null, [
            'name' => $category->name,
        ]);

        $this->categoryId = (string) $category->id;
        $this->reset('newCategoryName', 'newCategoryDescription');

        Flux::toast(__('expenses.category_created'));
    }

    public function save(): void
    {
        $data = $this->validate();

        $propertyId = ctype_digit($this->propertyId) ? (int) $this->propertyId : null;
        $unit = null;

        if (ctype_digit($this->unitId)) {
            $unit = Unit::query()->findOrFail((int) $this->unitId);

            if ($propertyId !== null && $propertyId !== $unit->property_id) {
                $this->addError('unitId', __('expenses.unit_property_mismatch'));

                return;
            }

            $propertyId = $unit->property_id;
        }

        $amountCentimes = null;

        if ($this->amount !== '') {
            $amount = Money::tryFromMajorUnits($this->amount);

            if ($amount === null || $amount->isNegative() || $amount->isZero()) {
                $this->addError('amount', __('validation.numeric', [
                    'attribute' => __('expenses.amount'),
                ]));

                return;
            }

            $amountCentimes = $amount->centimes;
        }

        $payload = [
            'property_id' => $propertyId,
            'unit_id' => $unit?->id,
            'expense_category_id' => ctype_digit($this->categoryId) ? (int) $this->categoryId : null,
            'description' => $data['description'],
            'amount_centimes' => $amountCentimes,
            'expense_date' => $data['expense_date'],
            'is_paid' => $this->is_paid,
            'payment_date' => $this->is_paid && $this->payment_date !== '' ? $this->payment_date : null,
            'payment_method' => $this->is_paid && $this->payment_method !== ''
                ? PaymentMethod::from($this->payment_method)
                : null,
            'payment_reference' => $this->is_paid && $this->payment_reference !== ''
                ? $this->payment_reference
                : null,
            'notes' => $this->notes !== '' ? $this->notes : null,
        ];

        if ($this->expenseId !== null) {
            $expense = Expense::query()->findOrFail($this->expenseId);
            $expense->update($payload);

            AuditLog::record('expense.updated', $expense, null, [
                'description' => $expense->description,
                'amount_centimes' => $expense->amount_centimes,
                'is_paid' => $expense->is_paid,
            ]);

            Flux::toast(__('expenses.expense_updated'));

            $this->redirect(route('expenses.show', $expense), navigate: true);

            return;
        }

        $expense = Expense::query()->create($payload);

        AuditLog::record('expense.created', $expense, null, [
            'description' => $expense->description,
            'amount_centimes' => $expense->amount_centimes,
            'is_paid' => $expense->is_paid,
        ]);

        Flux::toast(__('expenses.expense_created'));

        $this->redirect(route('expenses.show', $expense), navigate: true);
    }

    public function render(): View
    {
        $units = Unit::query()
            ->with('property')
            ->when(ctype_digit($this->propertyId), fn (Builder $query) => $query
                ->where('property_id', (int) $this->propertyId))
            ->orderBy('name')
            ->get();

        $categories = ExpenseCategory::query()
            ->active()
            ->orderBy('name')
            ->get();

        if (ctype_digit($this->categoryId) && ! $categories->contains('id', (int) $this->categoryId)) {
            $current = ExpenseCategory::query()->find((int) $this->categoryId);

            if ($current !== null) {
                $categories->push($current);
            }
        }

        return view('livewire.expenses.form', [
            'properties' => Property::query()->active()->orderBy('name')->get(),
            'units' => $units,
            'categories' => $categories->sortBy('name')->values(),
            'methods' => PaymentMethod::options(),
        ]);
    }
}
