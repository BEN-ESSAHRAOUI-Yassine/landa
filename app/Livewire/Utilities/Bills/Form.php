<?php

namespace App\Livewire\Utilities\Bills;

use App\Enums\UtilityType;
use App\Models\Property;
use App\Models\Unit;
use App\Models\UtilityBill;
use App\Models\UtilityMeter;
use App\Support\Money;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Form extends Component
{
    public ?int $billId = null;

    public string $type = 'electricity';

    public string $invoice_number = '';

    public string $period_start = '';

    public string $period_end = '';

    public string $issue_date = '';

    public string $due_date = '';

    public string $consumption = '';

    public string $amount = '';

    public string $fees = '';

    public string $propertyId = '';

    public string $unitId = '';

    public string $meterId = '';

    public string $notes = '';

    public function mount(?UtilityBill $bill = null): void
    {
        if ($bill !== null) {
            $this->billId = $bill->id;
            $this->type = $bill->utility_type->value;
            $this->invoice_number = $bill->invoice_number ?? '';
            $this->period_start = $bill->period_start?->toDateString() ?? '';
            $this->period_end = $bill->period_end?->toDateString() ?? '';
            $this->issue_date = $bill->issue_date?->toDateString() ?? '';
            $this->due_date = $bill->due_date?->toDateString() ?? '';
            $this->consumption = $bill->consumption !== null ? (string) $bill->consumption : '';
            $this->amount = $bill->amount_centimes !== null
                ? Money::fromCentimes($bill->amount_centimes)->format(false)
                : '';
            $this->fees = $bill->fees_centimes !== null
                ? Money::fromCentimes($bill->fees_centimes)->format(false)
                : '';
            $this->propertyId = (string) ($bill->property_id ?? '');
            $this->unitId = (string) ($bill->unit_id ?? '');
            $this->meterId = (string) ($bill->utility_meter_id ?? '');
            $this->notes = $bill->notes ?? '';

            return;
        }

        $requestedType = request()->query('type');

        $this->type = is_string($requestedType) && UtilityType::tryFrom($requestedType) !== null
            ? $requestedType
            : UtilityType::Electricity->value;

        $this->period_start = now()->startOfMonth()->toDateString();
        $this->period_end = now()->endOfMonth()->toDateString();
        $this->issue_date = today()->toDateString();
        $this->due_date = today()->addDays(10)->toDateString();

        $unitId = request()->query('unit');

        if (is_numeric($unitId)) {
            $unit = Unit::query()->find((int) $unitId);

            if ($unit !== null) {
                $this->unitId = (string) $unit->id;
                $this->propertyId = (string) $unit->property_id;
            }
        }

        $meterId = request()->query('meter');

        if (is_numeric($meterId)) {
            $meter = UtilityMeter::query()->find((int) $meterId);

            if ($meter !== null) {
                $this->type = $meter->utility_type->value;
                $this->meterId = (string) $meter->id;
                $this->propertyId = (string) ($meter->property_id ?? $this->propertyId);
                $this->unitId = (string) ($meter->unit_id ?? $this->unitId);
            }
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(UtilityType::class)],
            'invoice_number' => ['nullable', 'string', 'max:120'],
            'period_start' => ['nullable', 'date'],
            'period_end' => ['nullable', 'date', 'after_or_equal:period_start'],
            'issue_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'consumption' => ['nullable', 'numeric', 'min:0'],
            'amount' => ['nullable', 'string', 'max:30'],
            'fees' => ['nullable', 'string', 'max:30'],
            'propertyId' => ['nullable', 'integer', 'exists:properties,id'],
            'unitId' => ['nullable', 'integer', 'exists:units,id'],
            'meterId' => [
                'nullable',
                'integer',
                Rule::exists('utility_meters', 'id')
                    ->where(fn ($query) => $query->where('utility_type', $this->type)),
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function updatedPropertyId(): void
    {
        $this->unitId = '';
        $this->meterId = '';
    }

    public function updatedType(): void
    {
        $this->meterId = '';
    }

    public function updatedUnitId(): void
    {
        $this->meterId = '';

        if (! ctype_digit($this->unitId)) {
            return;
        }

        $unit = Unit::query()->find((int) $this->unitId);

        if ($unit !== null) {
            $this->propertyId = (string) $unit->property_id;
        }
    }

    public function updatedMeterId(): void
    {
        if (! ctype_digit($this->meterId)) {
            return;
        }

        $meter = UtilityMeter::query()->find((int) $this->meterId);

        if ($meter === null) {
            return;
        }

        if ($meter->property_id !== null) {
            $this->propertyId = (string) $meter->property_id;
        }

        if ($meter->unit_id !== null) {
            $this->unitId = (string) $meter->unit_id;
        }
    }

    public function save(): void
    {
        $this->consumption = str_replace([' ', "\u{00A0}", "\u{202F}", ','], ['', '', '', '.'], $this->consumption);

        $data = $this->validate();

        if ($this->propertyId === '' && $this->unitId === '') {
            $this->addError('propertyId', __('utilities.bill_location_required'));

            return;
        }

        $unit = null;

        if ($this->unitId !== '') {
            $unit = Unit::query()->findOrFail((int) $this->unitId);

            if ($this->propertyId !== '' && (int) $this->propertyId !== $unit->property_id) {
                $this->addError('unitId', __('utilities.unit_property_mismatch'));

                return;
            }

            $this->propertyId = (string) $unit->property_id;
        }

        $meter = null;

        if ($this->meterId !== '') {
            $meter = UtilityMeter::query()->findOrFail((int) $this->meterId);

            if ($meter->utility_type->value !== $this->type) {
                $this->addError('meterId', __('utilities.meter_type_mismatch'));

                return;
            }

            if ($meter->unit_id !== null && $meter->unit_id !== ($unit?->id)) {
                $this->addError('meterId', __('utilities.meter_unit_mismatch'));

                return;
            }
        }

        $amount = $this->parseMoney('amount');
        $fees = $this->parseMoney('fees');

        if ($amount === false || $fees === false) {
            return;
        }

        $payload = [
            'utility_type' => UtilityType::from($this->type),
            'invoice_number' => $this->invoice_number !== '' ? $this->invoice_number : null,
            'period_start' => $this->period_start !== '' ? $this->period_start : null,
            'period_end' => $this->period_end !== '' ? $this->period_end : null,
            'issue_date' => $this->issue_date !== '' ? $this->issue_date : null,
            'due_date' => $this->due_date !== '' ? $this->due_date : null,
            'consumption' => $this->consumption !== '' ? (float) $this->consumption : null,
            'amount_centimes' => $amount,
            'fees_centimes' => $fees,
            'property_id' => (int) $this->propertyId,
            'unit_id' => $unit?->id,
            'utility_meter_id' => $meter?->id,
            'notes' => $this->notes !== '' ? $this->notes : null,
        ];

        if ($this->billId !== null) {
            UtilityBill::query()->findOrFail($this->billId)->update($payload);
            Flux::toast(__('utilities.bill_updated'));

            $this->redirect(route('utility-bills.show', $this->billId), navigate: true);

            return;
        }

        $bill = UtilityBill::query()->create($payload);
        Flux::toast(__('utilities.bill_created'));

        $this->redirect(route('utility-bills.show', $bill), navigate: true);
    }

    public function render(): View
    {
        $type = UtilityType::from($this->type);

        $units = Unit::query()
            ->with('property')
            ->when(ctype_digit($this->propertyId), fn ($query) => $query
                ->where('property_id', (int) $this->propertyId))
            ->orderBy('name')
            ->get();

        $meters = UtilityMeter::query()
            ->where('utility_type', $type)
            ->when(ctype_digit($this->propertyId), fn ($query) => $query
                ->where('property_id', (int) $this->propertyId))
            ->orderBy('identifier')
            ->get();

        return view('livewire.utilities.bills.form', [
            'utilityType' => $type,
            'properties' => Property::query()->active()->orderBy('name')->get(),
            'units' => $units,
            'meters' => $meters,
            'types' => UtilityType::options(),
        ]);
    }

    private function parseMoney(string $field): int|false|null
    {
        if ($this->{$field} === '') {
            return null;
        }

        $money = Money::tryFromMajorUnits($this->{$field});

        if ($money === null || $money->isNegative()) {
            $this->addError($field, __('validation.numeric', [
                'attribute' => __('utilities.'.$field),
            ]));

            return false;
        }

        return $money->centimes;
    }
}
