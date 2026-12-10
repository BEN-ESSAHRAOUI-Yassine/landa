<?php

namespace App\Livewire\Documents;

use App\Enums\DocumentCategory;
use App\Models\AuditLog;
use App\Models\Bill;
use App\Models\BillAllocation;
use App\Models\Document;
use App\Models\MeterReading;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\Tenant;
use App\Models\TenantPayment;
use App\Models\Unit;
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

        $category = request()->query('category');

        if (is_string($category) && DocumentCategory::tryFrom($category) !== null) {
            $this->category = $category;
        }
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
            $propertyId = $unit->property_id;
        }

        $attributes = [
            'category' => DocumentCategory::from($this->category),
            'description' => $this->description !== '' ? $this->description : null,
            'property_id' => $propertyId,
            'unit_id' => $unit?->id,
            'tenant_id' => null,
            'rental_contract_id' => null,
            'tenant_payment_id' => null,
            'bill_id' => null,
            'bill_allocation_id' => null,
            'meter_reading_id' => null,
        ];

        if ($this->linkType !== '') {
            if (! ctype_digit($this->linkId)) {
                $this->addError('linkId', __('documents.invalid_link'));

                return;
            }

            $modelClass = $this->linkTypes()[$this->linkType];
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

                AuditLog::record('document.updated', $document, null, ['filename' => $document->original_filename]);
                Flux::toast(__('documents.document_updated'));
                $this->redirect(route('documents.show', $document), navigate: true);

                return;
            }

            if (! $this->file instanceof UploadedFile) {
                $this->addError('file', __('validation.required', ['attribute' => __('documents.file')]));

                return;
            }

            $document = $storage->store($this->file, $attributes);
            AuditLog::record('document.created', $document, null, ['filename' => $document->original_filename]);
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
            ->when(ctype_digit($this->propertyId), fn (Builder $query) => $query->where('property_id', (int) $this->propertyId))
            ->orderBy('name')->get();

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
            'bill' => Bill::class,
            'tenant_payment' => TenantPayment::class,
            'bill_allocation' => BillAllocation::class,
            'contract' => RentalContract::class,
            'tenant' => Tenant::class,
            'meter_reading' => MeterReading::class,
        ];
    }

    private function linkColumn(string $type): string
    {
        return match ($type) {
            'bill' => 'bill_id',
            'tenant_payment' => 'tenant_payment_id',
            'bill_allocation' => 'bill_allocation_id',
            'contract' => 'rental_contract_id',
            'tenant' => 'tenant_id',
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
            'bill' => Bill::query()->with('category')->orderByDesc('issue_date')->limit(100)->get()
                ->mapWithKeys(fn (Bill $bill): array => [$bill->id => $bill->title.' · '.($bill->bill_category_id !== null ? $bill->category->name : '')])->all(),
            'tenant_payment' => TenantPayment::query()->with('tenant')->orderByDesc('payment_date')->limit(100)->get()
                ->mapWithKeys(fn (TenantPayment $payment): array => [$payment->id => $payment->tenant->full_name.' · '.Money::fromCentimes($payment->amount)->format()])->all(),
            'bill_allocation' => BillAllocation::query()->with(['tenant', 'bill'])->orderByDesc('id')->limit(100)->get()
                ->mapWithKeys(fn (BillAllocation $allocation): array => [$allocation->id => $allocation->tenant->full_name.' · '.$allocation->bill->title])->all(),
            'contract' => RentalContract::query()->with(['unit.property', 'tenant'])->orderByDesc('start_date')->limit(100)->get()
                ->mapWithKeys(fn (RentalContract $contract): array => [$contract->id => $contract->unit->property->name.' · '.$contract->tenant->full_name])->all(),
            'tenant' => Tenant::query()->orderBy('full_name')->get()
                ->mapWithKeys(fn (Tenant $tenant): array => [$tenant->id => $tenant->full_name])->all(),
            'meter_reading' => MeterReading::query()->with('meter')->orderByDesc('reading_date')->limit(100)->get()
                ->mapWithKeys(fn (MeterReading $reading): array => [$reading->id => $reading->reading_date->translatedFormat('d M Y').' · '.$reading->meter->identifier])->all(),
            default => [],
        };
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolveExistingLink(Document $document): array
    {
        $map = [
            'bill' => 'bill_id',
            'tenant_payment' => 'tenant_payment_id',
            'bill_allocation' => 'bill_allocation_id',
            'contract' => 'rental_contract_id',
            'tenant' => 'tenant_id',
            'meter_reading' => 'meter_reading_id',
        ];

        foreach ($map as $type => $column) {
            if ($document->getAttribute($column) !== null) {
                return [$type, (string) $document->getAttribute($column)];
            }
        }

        return ['', ''];
    }

    private function applyLinkLocation(): void
    {
        if ($this->linkType === '' || ! ctype_digit($this->linkId)) {
            return;
        }

        $modelClass = $this->linkTypes()[$this->linkType];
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
        if ($record instanceof Bill) {
            return [$record->property_id ?? $record->unit?->property_id, $record->unit_id];
        }

        if ($record instanceof BillAllocation) {
            return [$record->bill->property_id ?? $record->bill->unit?->property_id, $record->unit_id ?? $record->bill->unit_id];
        }

        if ($record instanceof TenantPayment) {
            $propertyId = $record->rental_contract_id !== null
                ? $record->contract->unit->property_id
                : ($record->unit_id !== null ? $record->unit->property_id : null);
            $unitId = $record->unit_id ?? ($record->rental_contract_id !== null ? $record->contract->unit_id : null);

            return [$propertyId, $unitId];
        }

        if ($record instanceof RentalContract) {
            return [$record->unit->property_id, $record->unit_id];
        }

        if ($record instanceof MeterReading) {
            return [$record->meter->property_id ?? $record->meter->units()->first()?->property_id, null];
        }

        return [null, null];
    }
}
