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
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $property_id
 * @property UtilityType $utility_type
 * @property string $identifier
 * @property string|null $description
 * @property Carbon|null $installed_on
 * @property UtilityMeterStatus $status
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Property|null $property
 * @property-read Collection<int, Unit> $units
 * @property-read Collection<int, MeterReading> $readings
 * @property-read Collection<int, Bill> $bills
 */
#[Fillable([
    'property_id',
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
     * @return BelongsToMany<Unit, $this>
     */
    public function units(): BelongsToMany
    {
        return $this->belongsToMany(Unit::class, 'utility_meter_unit');
    }

    /**
     * @return HasMany<MeterReading, $this>
     */
    public function readings(): HasMany
    {
        return $this->hasMany(MeterReading::class);
    }

    /**
     * @return HasMany<Bill, $this>
     */
    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class);
    }

    public function isActive(): bool
    {
        return $this->status === UtilityMeterStatus::Active;
    }

    public function locationLabel(): string
    {
        $this->loadMissing('units.property');

        $units = $this->units;
        $property = $units->isEmpty() ? $this->property : $units->first()->property;

        if ($property === null) {
            return $this->identifier;
        }

        return $units->isEmpty()
            ? $property->name
            : $property->name.' · '.$units->pluck('name')->join(', ');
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
