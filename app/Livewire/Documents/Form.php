<?php

namespace App\Livewire\Documents;

use App\Enums\DocumentCategory;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\Expense;
use App\Models\MeterReading;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\RentCharge;
use App\Models\RentPayment;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\UtilityBill;
use App\Models\UtilityPayment;
use App\Services\DocumentStorage;
use App\Support\Money;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

class Form extends Component
{
    use WithFileUploads;

    public ?int $documentId = null;

    public mixed $file = null;

    public string $category = '';

    public string $description = '';

    public string $propertyId = '';

    public string $unitId = '';

    public string $linkType = '';

    public string $linkId = '';

    public string $existingFilename = '';

    public function mount(?Document $document = null): void
    {
        if ($document !== null) {
            $this->documentId = $document->id;
            $this->category = $document->category->value;
            $this->description = $document->description ?? '';
            $this->propertyId = (string) ($document->property_id ?? '');
            $this->unitId = (string) ($document->unit_id ?? '');
            $this->existingFilename = $document->original_filename;

            [$this->linkType, $this->linkId] = $this->resolveExistingLink($document);

            return;
        }

        $this->applyQueryPrefill();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'file' => [
                $this->documentId === null ? 'required' : 'nullable',
                File::types(config('property.documents.allowed_extensions'))
                    ->max((int) config('property.documents.max_kilobytes')),
            ],
            'category' => ['required', Rule::enum(DocumentCategory::class)],
            'description' => ['nullable', 'string', 'max:2000'],
            'propertyId' => ['nullable', 'integer', 'exists:properties,id'],
            'unitId' => ['nullable', 'integer', 'exists:units,id'],
            'linkType' => ['nullable', Rule::in(array_keys($this->linkTypes()))],
            'linkId' => ['nullable', 'integer'],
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

    public function updatedLinkType(): void
    {
        $this->linkId = '';
        $this->resetErrorBag('linkId');
    }

    public function updatedLinkId(): void
    {
        $this->applyLinkLocation();
    }

    public function save(DocumentStorage $storage): void
    {
        $this->validate();

        $propertyId = ctype_digit($this->propertyId) ? (int) $this->propertyId : null;
        $unit = null;

        if (ctype_digit($this->unitId)) {
            $unit = Unit::query()->findOrFail((int) $this->unitId);

            if ($propertyId !== null && $propertyId !== $unit->property_id) {
                $this->addError('unitId', __('documents.unit_property_mismatch'));

                return;
            }

            $propertyId = $unit->property_id;
        }

        $attributes = [
            'category' => DocumentCategory::from($this->category),
            'description' => $this->description !== '' ? $this->description : null,
            'property_id' => $propertyId,
            'unit_id' => $unit?->id,
            'tenant_id' => null,
            'rental_contract_id' => null,
            'rent_charge_id' => null,
            'rent_payment_id' => null,
            'utility_bill_id' => null,
            'utility_payment_id' => null,
            'expense_id' => null,
            'meter_reading_id' => null,
        ];

        if ($this->linkType !== '') {
            $modelClass = $this->linkTypes()[$this->linkType];

            if (! ctype_digit($this->linkId)) {
                $this->addError('linkId', __('documents.invalid_link'));

                return;
            }

            /** @var Model|null $record */
            $record = $modelClass::query()->find((int) $this->linkId);

            if ($record === null) {
                $this->addError('linkId', __('documents.invalid_link'));

                return;
            }

            $attributes[$this->linkColumn($this->linkType)] = $record->getKey();
        }

        try {
            if ($this->documentId !== null) {
                $document = Document::query()->findOrFail($this->documentId);

                if ($this->file instanceof UploadedFile) {
                    $storage->replace($document, $this->file, $attributes);
                } else {
                    $document->update($attributes);
                }

                AuditLog::record('document.updated', $document, null, [
                    'filename' => $document->original_filename,
                    'category' => $document->category->value,
                ]);

                Flux::toast(__('documents.document_updated'));

                $this->redirect(route('documents.show', $document), navigate: true);

                return;
            }

            if (! $this->file instanceof UploadedFile) {
                $this->addError('file', __('validation.required', [
                    'attribute' => __('documents.file'),
                ]));

                return;
            }

            $document = $storage->store($this->file, $attributes);

            AuditLog::record('document.created', $document, null, [
                'filename' => $document->original_filename,
                'category' => $document->category->value,
            ]);

            Flux::toast(__('documents.document_created'));

            $this->redirect(route('documents.show', $document), navigate: true);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }
        }
    }

    public function render(): View
    {
        $units = Unit::query()
            ->with('property')
            ->when(ctype_digit($this->propertyId), fn (Builder $query) => $query
                ->where('property_id', (int) $this->propertyId))
            ->orderBy('name')
            ->get();

        return view('livewire.documents.form', [
            'properties' => Property::query()->active()->orderBy('name')->get(),
            'units' => $units,
            'categories' => DocumentCategory::options(),
            'linkTypes' => $this->linkTypes(),
            'linkOptions' => $this->linkOptions(),
            'maxKilobytes' => (int) config('property.documents.max_kilobytes'),
            'allowedExtensions' => implode(', ', config('property.documents.allowed_extensions')),
        ]);
    }

    /**
     * @return array<string, class-string<Model>>
     */
    private function linkTypes(): array
    {
        return [
            'tenant' => Tenant::class,
            'contract' => RentalContract::class,
            'rent_charge' => RentCharge::class,
            'rent_payment' => RentPayment::class,
            'utility_bill' => UtilityBill::class,
            'utility_payment' => UtilityPayment::class,
            'expense' => Expense::class,
            'meter_reading' => MeterReading::class,
        ];
    }

    private function linkColumn(string $type): string
    {
        return match ($type) {
            'tenant' => 'tenant_id',
            'contract' => 'rental_contract_id',
            'rent_charge' => 'rent_charge_id',
            'rent_payment' => 'rent_payment_id',
            'utility_bill' => 'utility_bill_id',
            'utility_payment' => 'utility_payment_id',
            'expense' => 'expense_id',
            'meter_reading' => 'meter_reading_id',
            default => throw new \InvalidArgumentException("Unsupported document link type [{$type}]."),
        };
    }

    /**
     * @return array<int|string, string>
     */
    private function linkOptions(): array
    {
        return match ($this->linkType) {
            'tenant' => Tenant::query()
                ->orderBy('full_name')
                ->get()
                ->mapWithKeys(fn (Tenant $tenant): array => [$tenant->id => $tenant->full_name])
                ->all(),
            'contract' => RentalContract::query()
                ->with(['unit.property', 'tenant'])
                ->orderByDesc('start_date')
                ->get()
                ->mapWithKeys(fn (RentalContract $contract): array => [
                    $contract->id => $contract->unit->property->name.' · '.$contract->unit->name.' · '.$contract->tenant->full_name,
                ])
                ->all(),
            'rent_charge' => RentCharge::query()
                ->with(['contract.unit.property'])
                ->orderByDesc('billing_month')
                ->limit(100)
                ->get()
                ->mapWithKeys(fn (RentCharge $charge): array => [
                    $charge->id => $charge->billing_month->translatedFormat('M Y').' · '.$charge->contract->unit->property->name,
                ])
                ->all(),
            'rent_payment' => RentPayment::query()
                ->with(['charge.contract.unit.property'])
                ->orderByDesc('payment_date')
                ->limit(100)
                ->get()
                ->mapWithKeys(fn (RentPayment $payment): array => [
                    $payment->id => $payment->payment_date->translatedFormat('d M Y').' · '
                        .$payment->charge->contract->unit->property->name.' · '
                        .Money::fromCentimes($payment->amount_centimes)->format(),
                ])
                ->all(),
            'utility_bill' => UtilityBill::query()
                ->with(['property', 'unit'])
                ->orderByDesc('due_date')
                ->limit(100)
                ->get()
                ->mapWithKeys(function (UtilityBill $bill): array {
                    $location = $bill->property?->name;

                    if ($location === null && $bill->unit !== null) {
                        $location = $bill->unit->property->name;
                    }

                    return [
                        $bill->id => $bill->utility_type->label().' · '
                            .($bill->invoice_number ?? $bill->period_start?->translatedFormat('M Y') ?? '—')
                            .' · '.($location ?? '—'),
                    ];
                })
                ->all(),
            'utility_payment' => UtilityPayment::query()
                ->with(['bill.property', 'bill.unit'])
                ->orderByDesc('payment_date')
                ->limit(100)
                ->get()
                ->mapWithKeys(fn (UtilityPayment $payment): array => [
                    $payment->id => $payment->payment_date->translatedFormat('d M Y').' · '
                        .$payment->bill->utility_type->label().' · '
                        .Money::fromCentimes($payment->amount_centimes)->format(),
                ])
                ->all(),
            'expense' => Expense::query()
                ->orderByDesc('expense_date')
                ->limit(100)
                ->get()
                ->mapWithKeys(fn (Expense $expense): array => [
                    $expense->id => $expense->expense_date->translatedFormat('d M Y').' · '.$expense->description,
                ])
                ->all(),
            'meter_reading' => MeterReading::query()
                ->with('meter')
                ->orderByDesc('reading_date')
                ->limit(100)
                ->get()
                ->mapWithKeys(fn (MeterReading $reading): array => [
                    $reading->id => $reading->reading_date->translatedFormat('d M Y').' · '
                        .$reading->meter->identifier.' · '.$reading->reading_value,
                ])
                ->all(),
            default => [],
        };
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolveExistingLink(Document $document): array
    {
        $map = [
            'tenant' => 'tenant_id',
            'contract' => 'rental_contract_id',
            'rent_charge' => 'rent_charge_id',
            'rent_payment' => 'rent_payment_id',
            'utility_bill' => 'utility_bill_id',
            'utility_payment' => 'utility_payment_id',
            'expense' => 'expense_id',
            'meter_reading' => 'meter_reading_id',
        ];

        foreach ($map as $type => $column) {
            if ($document->getAttribute($column) !== null) {
                return [$type, (string) $document->getAttribute($column)];
            }
        }

        return ['', ''];
    }

    private function applyQueryPrefill(): void
    {
        $propertyId = request()->query('property');
        $unitId = request()->query('unit');
        $category = request()->query('category');

        if (is_numeric($unitId)) {
            $unit = Unit::query()->find((int) $unitId);

            if ($unit !== null) {
                $this->unitId = (string) $unit->id;
                $this->propertyId = (string) $unit->property_id;
            }
        } elseif (is_numeric($propertyId)) {
            $this->propertyId = (string) (int) $propertyId;
        }

        if (is_string($category) && DocumentCategory::tryFrom($category) !== null) {
            $this->category = $category;
        }

        $links = [
            'tenant' => 'tenant',
            'contract' => 'contract',
            'charge' => 'rent_charge',
            'rent-payment' => 'rent_payment',
            'bill' => 'utility_bill',
            'utility-payment' => 'utility_payment',
            'expense' => 'expense',
            'reading' => 'meter_reading',
        ];

        foreach ($links as $parameter => $type) {
            $value = request()->query($parameter);

            if (is_numeric($value)) {
                $this->linkType = $type;
                $this->linkId = (string) (int) $value;

                return;
            }
        }
    }

    private function applyLinkLocation(): void
    {
        if ($this->linkType === '' || ! ctype_digit($this->linkId)) {
            return;
        }

        $modelClass = $this->linkTypes()[$this->linkType];
        /** @var Model|null $record */
        $record = $modelClass::query()->find((int) $this->linkId);

        if ($record === null) {
            return;
        }

        [$propertyId, $unitId] = $this->locationFor($record);

        if ($propertyId !== null) {
            $this->propertyId = (string) $propertyId;
        }

        if ($unitId !== null) {
            $this->unitId = (string) $unitId;
        }
    }

    /**
     * @return array{0: int|null, 1: int|null}
     */
    private function locationFor(Model $record): array
    {
        if ($record instanceof RentalContract) {
            return [$record->unit->property_id, $record->unit_id];
        }

        if ($record instanceof RentCharge) {
            return [$record->contract->unit->property_id, $record->contract->unit_id];
        }

        if ($record instanceof RentPayment) {
            return [$record->charge->contract->unit->property_id, $record->charge->contract->unit_id];
        }

        if ($record instanceof UtilityBill) {
            return [$record->property_id ?? $record->unit?->property_id, $record->unit_id];
        }

        if ($record instanceof UtilityPayment) {
            return [
                $record->bill->property_id ?? $record->bill->unit?->property_id,
                $record->bill->unit_id,
            ];
        }

        if ($record instanceof Expense) {
            return [$record->property_id ?? $record->unit?->property_id, $record->unit_id];
        }

        if ($record instanceof MeterReading) {
            return [$record->meter->property_id, $record->meter->unit_id];
        }

        return [null, null];
    }
}
