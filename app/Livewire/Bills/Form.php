<?php

namespace App\Livewire\Bills;

use App\Models\Bill;
use App\Models\BillCategory;
use App\Models\Property;
use App\Models\Unit;
use App\Models\UtilityMeter;
use App\Services\Bills\BillRecorder;
use App\Support\Money;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

class Form extends Component
{
    public ?int $billId = null;

    public string $title = '';

    public string $categoryId = '';

    public string $propertyId = '';

    public string $unitId = '';

    public string $supplier = '';

    public string $amount = '';

    public string $period_start = '';

    public string $period_end = '';

    public string $issue_date = '';

    public string $due_date = '';

    public string $consumption = '';

    public string $unit_of_measure = '';

    public string $utility_meter_id = '';

    public bool $paid_to_supplier = false;

    public string $supplier_payment_date = '';

    public string $supplier_payment_method = '';

    public string $supplier_reference = '';

    public string $notes = '';

    public function mount(?Bill $bill = null): void
    {
        if ($bill !== null) {
            $this->billId = $bill->id;
            $this->title = $bill->title;
            $this->categoryId = (string) ($bill->bill_category_id ?? '');
            $this->propertyId = (string) ($bill->property_id ?? '');
            $this->unitId = (string) ($bill->unit_id ?? '');
            $this->supplier = $bill->supplier ?? '';
            $this->amount = $bill->amount !== null ? Money::fromCentimes($bill->amount)->format(false) : '';
            $this->period_start = $bill->period_start?->toDateString() ?? '';
            $this->period_end = $bill->period_end?->toDateString() ?? '';
            $this->issue_date = $bill->issue_date?->toDateString() ?? '';
            $this->due_date = $bill->due_date?->toDateString() ?? '';
            $this->consumption = $bill->consumption !== null ? (string) $bill->consumption : '';
            $this->unit_of_measure = $bill->unit_of_measure ?? '';
            $this->utility_meter_id = (string) ($bill->utility_meter_id ?? '');
            $this->paid_to_supplier = $bill->paid_to_supplier;
            $this->supplier_payment_date = $bill->supplier_payment_date?->toDateString() ?? '';
            $this->supplier_payment_method = $bill->supplier_payment_method ?? '';
            $this->supplier_reference = $bill->supplier_reference ?? '';
            $this->notes = $bill->notes ?? '';

            return;
        }

        $this->issue_date = today()->toDateString();
    }

    public function updatedPropertyId(): void
    {
        $this->unitId = '';
    }

    public function save(BillRecorder $recorder): void
    {
        $this->validate([
            'title' => ['required', 'string', 'max:190'],
            'categoryId' => ['nullable', 'integer', 'exists:bill_categories,id'],
            'propertyId' => ['nullable', 'integer', 'exists:properties,id'],
            'unitId' => ['nullable', 'integer', 'exists:units,id'],
            'supplier' => ['nullable', 'string', 'max:190'],
            'amount' => ['nullable', 'string', 'max:30'],
            'period_start' => ['nullable', 'date'],
            'period_end' => ['nullable', 'date', 'after_or_equal:period_start'],
            'issue_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'consumption' => ['nullable', 'numeric', 'min:0'],
            'unit_of_measure' => ['nullable', 'string', 'max:20'],
            'utility_meter_id' => ['nullable', 'integer', 'exists:utility_meters,id'],
            'supplier_payment_date' => ['nullable', 'date'],
            'supplier_payment_method' => ['nullable', 'string', 'max:40'],
            'supplier_reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $amount = null;

        if ($this->amount !== '') {
            $money = Money::tryFromMajorUnits($this->amount);

            if ($money === null || $money->centimes < 0) {
                $this->addError('amount', __('validation.numeric', ['attribute' => __('bills.amount')]));

                return;
            }

            $amount = $money->centimes;
        }

        $payload = [
            'bill_category_id' => ctype_digit($this->categoryId) ? (int) $this->categoryId : null,
            'property_id' => ctype_digit($this->propertyId) ? (int) $this->propertyId : null,
            'unit_id' => ctype_digit($this->unitId) ? (int) $this->unitId : null,
            'supplier' => $this->supplier !== '' ? $this->supplier : null,
            'title' => $this->title,
            'amount' => $amount,
            'period_start' => $this->period_start !== '' ? $this->period_start : null,
            'period_end' => $this->period_end !== '' ? $this->period_end : null,
            'issue_date' => $this->issue_date !== '' ? $this->issue_date : null,
            'due_date' => $this->due_date !== '' ? $this->due_date : null,
            'consumption' => $this->consumption !== '' ? (float) $this->consumption : null,
            'unit_of_measure' => $this->unit_of_measure !== '' ? $this->unit_of_measure : null,
            'utility_meter_id' => ctype_digit($this->utility_meter_id) ? (int) $this->utility_meter_id : null,
            'paid_to_supplier' => $this->paid_to_supplier,
            'supplier_payment_date' => $this->paid_to_supplier && $this->supplier_payment_date !== '' ? $this->supplier_payment_date : null,
            'supplier_payment_method' => $this->paid_to_supplier && $this->supplier_payment_method !== '' ? $this->supplier_payment_method : null,
            'supplier_reference' => $this->paid_to_supplier && $this->supplier_reference !== '' ? $this->supplier_reference : null,
            'notes' => $this->notes !== '' ? $this->notes : null,
        ];

        if ($this->billId !== null) {
            $bill = Bill::query()->findOrFail($this->billId);
            $recorder->update($bill, $payload);
            Flux::toast(__('bills.bill_updated'));
            $this->redirect(route('bills.show', $bill), navigate: true);

            return;
        }

        $bill = $recorder->create($payload);
        Flux::toast(__('bills.bill_created'));
        $this->redirect(route('bills.show', $bill), navigate: true);
    }

    public function render(): View
    {
        $units = Unit::query()
            ->with('property')
            ->when(ctype_digit($this->propertyId), fn (Builder $query) => $query
                ->where('property_id', (int) $this->propertyId))
            ->orderBy('name')
            ->get();

        return view('livewire.bills.form', [
            'categories' => BillCategory::query()->active()->orderBy('name')->get(),
            'properties' => Property::query()->active()->orderBy('name')->get(),
            'units' => $units,
            'meters' => UtilityMeter::query()->orderBy('identifier')->get(),
        ]);
    }
}
