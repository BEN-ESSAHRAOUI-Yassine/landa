<?php

namespace App\Models;

use App\Casts\MoneyCast;
use Carbon\CarbonImmutable;
use Database\Factories\BillFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $bill_category_id
 * @property int|null $property_id
 * @property int|null $unit_id
 * @property string|null $supplier
 * @property string $title
 * @property string|null $description
 * @property int|null $amount
 * @property string $billing_period
 * @property Carbon|null $issue_date
 * @property Carbon|null $due_date
 * @property int|null $utility_meter_id
 * @property bool $paid_to_supplier
 * @property bool $paid_before_ownership
 * @property bool $excluded_from_reports
 * @property Carbon|null $supplier_payment_date
 * @property string|null $supplier_payment_method
 * @property string|null $supplier_reference
 * @property string|null $notes
 * @property Carbon|null $archived_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read BillCategory|null $category
 * @property-read Property|null $property
 * @property-read Unit|null $unit
 * @property-read UtilityMeter|null $meter
 * @property-read Collection<int, BillAllocation> $allocations
 */
#[Fillable([
    'bill_category_id',
    'property_id',
    'unit_id',
    'supplier',
    'title',
    'description',
    'amount',
    'billing_period',
    'issue_date',
    'due_date',
    'utility_meter_id',
    'paid_to_supplier',
    'paid_before_ownership',
    'excluded_from_reports',
    'supplier_payment_date',
    'supplier_payment_method',
    'supplier_reference',
    'notes',
])]
class Bill extends Model
{
    /** @use HasFactory<BillFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => MoneyCast::class,
            'issue_date' => 'date',
            'due_date' => 'date',
            'paid_to_supplier' => 'boolean',
            'paid_before_ownership' => 'boolean',
            'excluded_from_reports' => 'boolean',
            'supplier_payment_date' => 'date',
            'archived_at' => 'datetime',
        ];
    }

    /**
     * Accepts "09-2026", "9-2026", "09/2026" or "2026-09" and stores "2026-09".
     */
    public static function normalizeBillingPeriod(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        if (preg_match('/^(\d{4})-(\d{1,2})$/', $value, $matches) === 1) {
            $year = (int) $matches[1];
            $month = (int) $matches[2];
        } elseif (preg_match('~^(\d{1,2})[-/](\d{4})$~', $value, $matches) === 1) {
            $month = (int) $matches[1];
            $year = (int) $matches[2];
        } else {
            return null;
        }

        if ($month < 1 || $month > 12 || $year < 2000 || $year > 2100) {
            return null;
        }

        return sprintf('%04d-%02d', $year, $month);
    }

    public static function formatBillingPeriod(?string $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        if (preg_match('/^(\d{4})-(\d{2})$/', $value, $matches) !== 1) {
            return $value;
        }

        return $matches[2].'-'.$matches[1];
    }

    public function billingPeriodStart(): ?CarbonImmutable
    {
        if ($this->billing_period === '') {
            return null;
        }

        try {
            $period = CarbonImmutable::createFromFormat('Y-m', $this->billing_period);
        } catch (\Throwable) {
            return null;
        }

        return $period instanceof CarbonImmutable ? $period->startOfMonth() : null;
    }

    public function billingPeriodLabel(): string
    {
        return self::formatBillingPeriod($this->billing_period);
    }

    /**
     * @return BelongsTo<BillCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(BillCategory::class, 'bill_category_id');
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
     * @return BelongsTo<UtilityMeter, $this>
     */
    public function meter(): BelongsTo
    {
        return $this->belongsTo(UtilityMeter::class, 'utility_meter_id');
    }

    /**
     * @return HasMany<BillAllocation, $this>
     */
    public function allocations(): HasMany
    {
        return $this->hasMany(BillAllocation::class);
    }

    /**
     * @return HasMany<Document, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /**
     * @param  Builder<Bill>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    /**
     * @param  Builder<Bill>  $query
     */
    public function scopeUnknownAmount(Builder $query): void
    {
        $query->whereNull('amount');
    }

    /**
     * Bills that take part in every monetary calculation.
     *
     * @param  Builder<Bill>  $query
     */
    public function scopeCounted(Builder $query): void
    {
        $query->where('paid_before_ownership', false)
            ->where('excluded_from_reports', false);
    }

    /**
     * Bills deliberately kept outside every monetary calculation.
     *
     * @param  Builder<Bill>  $query
     */
    public function scopeExcludedFromCalculations(Builder $query): void
    {
        $query->where(function (Builder $query): void {
            $query->where('paid_before_ownership', true)
                ->orWhere('excluded_from_reports', true);
        });
    }

    /**
     * @param  Builder<Bill>  $query
     */
    public function scopeForProperty(Builder $query, int $propertyId): void
    {
        $query->where(function (Builder $query) use ($propertyId): void {
            $query->where('property_id', $propertyId)
                ->orWhereHas('unit', fn (Builder $query) => $query->where('property_id', $propertyId));
        });
    }

    public function countsInCalculations(): bool
    {
        return ! $this->paid_before_ownership && ! $this->excluded_from_reports;
    }

    public function isPaidBeforeOwnership(): bool
    {
        return $this->paid_before_ownership;
    }

    public function isExcludedFromReports(): bool
    {
        return $this->excluded_from_reports;
    }

    public function canBeAllocated(): bool
    {
        return $this->countsInCalculations() && ! $this->isArchived();
    }

    public function isAmountKnown(): bool
    {
        return $this->amount !== null;
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function archive(): void
    {
        if (! $this->isArchived()) {
            $this->forceFill(['archived_at' => now()])->save();
        }
    }

    public function restore(): void
    {
        $this->forceFill(['archived_at' => null])->save();
    }
}
