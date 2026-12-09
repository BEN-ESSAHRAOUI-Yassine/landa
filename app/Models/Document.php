<?php

namespace App\Models;

use App\Enums\DocumentCategory;
use Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property DocumentCategory $category
 * @property string $original_filename
 * @property string $stored_filename
 * @property string $mime_type
 * @property int $size_bytes
 * @property string $disk
 * @property string $path
 * @property string|null $description
 * @property int|null $property_id
 * @property int|null $unit_id
 * @property int|null $tenant_id
 * @property int|null $rental_contract_id
 * @property int|null $rent_charge_id
 * @property int|null $rent_payment_id
 * @property int|null $utility_bill_id
 * @property int|null $utility_payment_id
 * @property int|null $expense_id
 * @property int|null $meter_reading_id
 * @property Carbon $uploaded_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Property|null $property
 * @property-read Unit|null $unit
 * @property-read Tenant|null $tenant
 * @property-read RentalContract|null $rentalContract
 * @property-read RentCharge|null $rentCharge
 * @property-read RentPayment|null $rentPayment
 * @property-read UtilityBill|null $utilityBill
 * @property-read UtilityPayment|null $utilityPayment
 * @property-read Expense|null $expense
 * @property-read MeterReading|null $meterReading
 */
#[Fillable([
    'category',
    'original_filename',
    'stored_filename',
    'mime_type',
    'size_bytes',
    'disk',
    'path',
    'description',
    'property_id',
    'unit_id',
    'tenant_id',
    'rental_contract_id',
    'rent_charge_id',
    'rent_payment_id',
    'utility_bill_id',
    'utility_payment_id',
    'expense_id',
    'meter_reading_id',
    'uploaded_at',
])]
class Document extends Model
{
    /** @use HasFactory<DocumentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => DocumentCategory::class,
            'size_bytes' => 'integer',
            'uploaded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Property, $this>
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * @return BelongsTo<RentalContract, $this>
     */
    public function rentalContract(): BelongsTo
    {
        return $this->belongsTo(RentalContract::class);
    }

    /**
     * @return BelongsTo<RentCharge, $this>
     */
    public function rentCharge(): BelongsTo
    {
        return $this->belongsTo(RentCharge::class);
    }

    /**
     * @return BelongsTo<RentPayment, $this>
     */
    public function rentPayment(): BelongsTo
    {
        return $this->belongsTo(RentPayment::class);
    }

    /**
     * @return BelongsTo<UtilityBill, $this>
     */
    public function utilityBill(): BelongsTo
    {
        return $this->belongsTo(UtilityBill::class);
    }

    /**
     * @return BelongsTo<UtilityPayment, $this>
     */
    public function utilityPayment(): BelongsTo
    {
        return $this->belongsTo(UtilityPayment::class);
    }

    /**
     * @return BelongsTo<Expense, $this>
     */
    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class);
    }

    /**
     * @return BelongsTo<MeterReading, $this>
     */
    public function meterReading(): BelongsTo
    {
        return $this->belongsTo(MeterReading::class);
    }

    /**
     * @param  Builder<Document>  $query
     */
    public function scopeForProperty(Builder $query, int $propertyId): void
    {
        $query->where('property_id', $propertyId);
    }

    /**
     * @param  Builder<Document>  $query
     */
    public function scopeOfCategory(Builder $query, DocumentCategory $category): void
    {
        $query->where('category', $category);
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }

    public function isPdf(): bool
    {
        return $this->mime_type === 'application/pdf';
    }

    public function isPreviewable(): bool
    {
        return $this->isImage() || $this->isPdf();
    }

    public function extension(): string
    {
        return strtolower(pathinfo($this->stored_filename, PATHINFO_EXTENSION));
    }

    public function sizeForHumans(): string
    {
        return self::formatBytes($this->size_bytes);
    }

    public static function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' '.__('documents.units.bytes');
        }

        $separator = app()->getLocale() === 'fr' ? ',' : '.';

        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 1, $separator, ' ').' '.__('documents.units.kilobytes');
        }

        return number_format($bytes / 1048576, 1, $separator, ' ').' '.__('documents.units.megabytes');
    }

    /**
     * Describe the record this document is attached to, if any.
     */
    public function linkedRecordLabel(): ?string
    {
        if ($this->rental_contract_id !== null) {
            return __('documents.link_types.contract').' · '.$this->contractLabel();
        }

        if ($this->rent_charge_id !== null) {
            return __('documents.link_types.rent_charge').' · '.$this->chargeLabel();
        }

        if ($this->rent_payment_id !== null) {
            return __('documents.link_types.rent_payment').' · '.$this->rentPaymentLabel();
        }

        if ($this->utility_bill_id !== null) {
            return __('documents.link_types.utility_bill').' · '.$this->billLabel();
        }

        if ($this->utility_payment_id !== null) {
            return __('documents.link_types.utility_payment').' · '.$this->utilityPaymentLabel();
        }

        if ($this->expense_id !== null) {
            return __('documents.link_types.expense').' · '.$this->expenseLabel();
        }

        if ($this->meter_reading_id !== null) {
            return __('documents.link_types.meter_reading').' · '.$this->readingLabel();
        }

        if ($this->tenant_id !== null) {
            return __('documents.link_types.tenant').' · '.$this->tenant?->full_name;
        }

        return null;
    }

    private function contractLabel(): string
    {
        $contract = $this->rentalContract;

        if ($contract === null) {
            return '—';
        }

        return $contract->unit->property->name.' · '.$contract->unit->name.' · '.$contract->tenant->full_name;
    }

    private function chargeLabel(): string
    {
        $charge = $this->rentCharge;

        if ($charge === null) {
            return '—';
        }

        return $charge->billing_month->translatedFormat('M Y').' · '.$charge->contract->unit->property->name;
    }

    private function rentPaymentLabel(): string
    {
        $payment = $this->rentPayment;

        if ($payment === null) {
            return '—';
        }

        return $payment->payment_date->translatedFormat('d M Y').' · '.$payment->charge->contract->unit->property->name;
    }

    private function billLabel(): string
    {
        $bill = $this->utilityBill;

        if ($bill === null) {
            return '—';
        }

        return $bill->utility_type->label().' · '.($bill->invoice_number ?? $bill->period_start?->translatedFormat('M Y') ?? '—');
    }

    private function utilityPaymentLabel(): string
    {
        $payment = $this->utilityPayment;

        if ($payment === null) {
            return '—';
        }

        return $payment->payment_date->translatedFormat('d M Y').' · '.$payment->bill->utility_type->label();
    }

    private function expenseLabel(): string
    {
        $expense = $this->expense;

        if ($expense === null) {
            return '—';
        }

        return $expense->expense_date->translatedFormat('d M Y').' · '.$expense->description;
    }

    private function readingLabel(): string
    {
        $reading = $this->meterReading;

        if ($reading === null) {
            return '—';
        }

        return $reading->reading_date->translatedFormat('d M Y').' · '.$reading->meter->identifier;
    }
}
