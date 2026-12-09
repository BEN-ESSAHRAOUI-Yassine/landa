<?php

namespace App\Models;

use App\Enums\UtilityMeterStatus;
use App\Enums\UtilityType;
use Database\Factories\UtilityMeterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $property_id
 * @property int|null $unit_id
 * @property UtilityType $utility_type
 * @property string $identifier
 * @property string|null $description
 * @property Carbon|null $installed_on
 * @property UtilityMeterStatus $status
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Property|null $property
 * @property-read Unit|null $unit
 * @property-read Collection<int, MeterReading> $readings
 * @property-read Collection<int, UtilityBill> $bills
 */
#[Fillable([
    'property_id',
    'unit_id',
    'utility_type',
    'identifier',
    'description',
    'installed_on',
    'status',
    'notes',
])]
class UtilityMeter extends Model
{
    /** @use HasFactory<UtilityMeterFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'utility_type' => UtilityType::class,
            'status' => UtilityMeterStatus::class,
            'installed_on' => 'date',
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
     * @return HasMany<MeterReading, $this>
     */
    public function readings(): HasMany
    {
        return $this->hasMany(MeterReading::class);
    }

    /**
     * @return HasMany<UtilityBill, $this>
     */
    public function bills(): HasMany
    {
        return $this->hasMany(UtilityBill::class);
    }

    public function isActive(): bool
    {
        return $this->status === UtilityMeterStatus::Active;
    }

    public function locationLabel(): string
    {
        $property = $this->unit->property ?? $this->property;

        if ($property === null) {
            return $this->identifier;
        }

        return $this->unit !== null
            ? $property->name.' · '.$this->unit->name
            : $property->name;
    }

    public function previousReadingFor(MeterReading $reading): ?MeterReading
    {
        return $this->readings()
            ->whereDate('reading_date', '<', $reading->reading_date->toDateString())
            ->latest('reading_date')
            ->latest('id')
            ->first();
    }

    public function latestReading(): ?MeterReading
    {
        return $this->readings()
            ->latest('reading_date')
            ->latest('id')
            ->first();
    }
}
