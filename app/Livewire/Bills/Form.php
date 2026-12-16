<?php

namespace App\Livewire\Bills;

use App\Enums\UtilityType;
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

    public string $billing_period = '';

    public string $issue_date = '';

    public string $due_date = '';

    public string $utility_meter_id = '';

    public bool $paid_to_supplier = false;

    public bool $paid_before_ownership = false;

    public bool $excluded_from_reports = false;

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
            $this->billing_period = $bill->billingPeriodLabel();
            $this->issue_date = $bill->issue_date?->toDateString() ?? '';
            $this->due_date = $bill->due_date?->toDateString() ?? '';
            $this->utility_meter_id = (string) ($bill->utility_meter_id ?? '');
            $this->paid_to_supplier = $bill->paid_to_supplier;
            $this->paid_before_ownership = $bill->paid_before_ownership;
            $this->excluded_from_reports = $bill->excluded_from_reports;
            $this->supplier_payment_date = $bill->supplier_payment_date?->toDateString() ?? '';
            $this->supplier_payment_method = $bill->supplier_payment_method ?? '';
            $this->supplier_reference = $bill->supplier_reference ?? '';
            $this->notes = $bill->notes ?? '';

            return;
        }

        $this->issue_date = today()->toDateString();
        $this->billing_period = now()->format('m-Y');

        $meterId = request()->query('meter');

        if (is_numeric($meterId)) {
            $meter = UtilityMeter::query()->find((int) $meterId);

            if ($meter !== null) {
                $this->utility_meter_id = (string) $meter->id;
                $this->propertyId = (string) ($meter->property_id ?? $this->propertyId);

                if ($meter->property_id === null) {
                    $this->propertyId = (string) ($meter->units()->value('property_id') ?? '');
                }
            }
        }
    }

    public function updatedPropertyId(): void
    {
        $this->unitId = '';
    }

    public function updatedCategoryId(): void
    {
        $utilityType = $this->selectedCategoryUtilityType();

        if ($utilityType === null || $this->utility_meter_id === '') {
            return;
        }

        $meter = UtilityMeter::query()->find((int) $this->utility_meter_id);

        if ($meter === null || $meter->utility_type !== $utilityType) {
            $this->utility_meter_id = '';
        }
    }

    public function updatedPaidBeforeOwnership(): void
    {
        if (! $this->paid_before_ownership) {
            return;
        }

        $this->paid_to_supplier = false;
        $this->supplier_payment_date = '';
        $this->supplier_payment_method = '';
        $this->supplier_reference = '';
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
            'billing_period' => ['required', 'string', 'max:10'],
            'issue_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'utility_meter_id' => ['nullable', 'integer', 'exists:utility_meters,id'],
            'supplier_payment_date' => ['nullable', 'date'],
            'supplier_payment_method' => ['nullable', 'string', 'max:40'],
            'supplier_reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $billingPeriod = Bill::normalizeBillingPeriod($this->billing_period);

        if ($billingPeriod === null) {
            $this->addError('billing_period', __('bills.invalid_billing_period'));

            return;
        }

        $amount = null;

        $meterId = ctype_digit($this->utility_meter_id) ? (int) $this->utility_meter_id : null;
        $utilityType = $this->selectedCategoryUtilityType();

        if ($meterId !== null && $utilityType !== null) {
            $meterType = UtilityMeter::query()->whereKey($meterId)->value('utility_type');
            $meterType = $meterType instanceof UtilityType
                ? $meterType
                : ($meterType !== null ? UtilityType::tryFrom((string) $meterType) : null);

            if ($meterType !== $utilityType) {
                $this->addError('utility_meter_id', __('utilities.meter_type_mismatch'));

                return;
            }
        }

        if ($this->amount !== '') {
            $money = Money::tryFromMajorUnits($this->amount);

            if ($money === null || $money->centimes < 0) {
                $this->addError('amount', __('validation.numeric', ['attribute' => __('bills.amount')]));

                return;
            }

            $amount = $money->centimes;
        }

        $paidToSupplier = $this->paid_to_supplier && ! $this->paid_before_ownership;

        $payload = [
            'bill_category_id' => ctype_digit($this->categoryId) ? (int) $this->categoryId : null,
            'property_id' => ctype_digit($this->propertyId) ? (int) $this->propertyId : null,
            'unit_id' => ctype_digit($this->unitId) ? (int) $this->unitId : null,
            'supplier' => $this->supplier !== '' ? $this->supplier : null,
            'title' => $this->title,
            'amount' => $amount,
            'billing_period' => $billingPeriod,
            'issue_date' => $this->issue_date !== '' ? $this->issue_date : null,
            'due_date' => $this->due_date !== '' ? $this->due_date : null,
            'utility_meter_id' => $meterId,
            'paid_to_supplier' => $paidToSupplier,
            'paid_before_ownership' => $this->paid_before_ownership,
            'excluded_from_reports' => $this->excluded_from_reports,
            'supplier_payment_date' => $paidToSupplier && $this->supplier_payment_date !== '' ? $this->supplier_payment_date : null,
            'supplier_payment_method' => $paidToSupplier && $this->supplier_payment_method !== '' ? $this->supplier_payment_method : null,
            'supplier_reference' => $paidToSupplier && $this->supplier_reference !== '' ? $this->supplier_reference : null,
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

        $utilityType = $this->selectedCategoryUtilityType();

        $meters = UtilityMeter::query()
            ->when($utilityType !== null, fn (Builder $query) => $query
                ->where('utility_type', $utilityType))
            ->orderBy('identifier')
            ->get();

        return view('livewire.bills.form', [
            'categories' => BillCategory::query()->active()->orderBy('name')->get(),
            'properties' => Property::query()->active()->orderBy('name')->get(),
            'units' => $units,
            'meters' => $meters,
            'utilityType' => $utilityType,
        ]);
    }

    private function selectedCategoryUtilityType(): ?UtilityType
    {
        if (! ctype_digit($this->categoryId)) {
            return null;
        }

        $value = BillCategory::query()->whereKey((int) $this->categoryId)->value('utility_type');

        if ($value instanceof UtilityType) {
            return $value;
        }

        return $value !== null ? UtilityType::tryFrom((string) $value) : null;
    }
}
