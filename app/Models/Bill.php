<?php

namespace App\Models;

use App\Casts\MoneyCast;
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
 * @property Carbon|null $period_start
 * @property Carbon|null $period_end
 * @property Carbon|null $issue_date
 * @property Carbon|null $due_date
 * @property float|null $consumption
 * @property string|null $unit_of_measure
 * @property int|null $utility_meter_id
 * @property int|null $meter_reading_id
 * @property bool $paid_to_supplier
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
    'period_start',
    'period_end',
    'issue_date',
    'due_date',
    'consumption',
    'unit_of_measure',
    'utility_meter_id',
    'meter_reading_id',
    'paid_to_supplier',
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
            'consumption' => 'float',
            'period_start' => 'date',
            'period_end' => 'date',
            'issue_date' => 'date',
            'due_date' => 'date',
            'paid_to_supplier' => 'boolean',
            'supplier_payment_date' => 'date',
            'archived_at' => 'datetime',
        ];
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
     * @param  Builder<Bill>  $query
     */
    public function scopeForProperty(Builder $query, int $propertyId): void
    {
        $query->where(function (Builder $query) use ($propertyId): void {
            $query->where('property_id', $propertyId)
                ->orWhereHas('unit', fn (Builder $query) => $query->where('property_id', $propertyId));
        });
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
