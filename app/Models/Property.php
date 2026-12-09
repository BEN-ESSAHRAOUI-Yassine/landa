<?php

namespace App\Models;

use App\Enums\ContractStatus;
use App\Enums\PropertyType;
use App\Enums\UnitStatus;
use Database\Factories\PropertyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property PropertyType $type
 * @property string $address
 * @property string $city
 * @property string|null $postal_code
 * @property string|null $description
 * @property string|null $photo_path
 * @property string|null $notes
 * @property Carbon|null $archived_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read int|null $units_count
 */
#[Fillable([
    'name',
    'type',
    'address',
    'city',
    'postal_code',
    'description',
    'photo_path',
    'notes',
])]
class Property extends Model
{
    /** @use HasFactory<PropertyFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => PropertyType::class,
            'archived_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<Unit, $this>
     */
    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }

    /**
     * @return HasManyThrough<RentalContract, Unit, $this>
     */
    public function contracts(): HasManyThrough
    {
        return $this->hasManyThrough(RentalContract::class, Unit::class);
    }

    /**
     * @return HasMany<UtilityMeter, $this>
     */
    public function utilityMeters(): HasMany
    {
        return $this->hasMany(UtilityMeter::class);
    }

    /**
     * @return HasMany<UtilityBill, $this>
     */
    public function utilityBills(): HasMany
    {
        return $this->hasMany(UtilityBill::class);
    }

    /**
     * @return HasMany<Expense, $this>
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    /**
     * @return HasMany<Document, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /**
     * @param  Builder<Property>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    /**
     * @param  Builder<Property>  $query
     */
    public function scopeArchived(Builder $query): void
    {
        $query->whereNotNull('archived_at');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function archive(): bool
    {
        if ($this->isArchived() || $this->hasActiveContracts()) {
            return false;
        }

        $this->forceFill(['archived_at' => now()])->save();

        return true;
    }

    public function restore(): void
    {
        $this->forceFill(['archived_at' => null])->save();
    }

    public function hasActiveContracts(): bool
    {
        return $this->contracts()->where('rental_contracts.status', ContractStatus::Active)->exists();
    }

    /**
     * Sum of the monthly rent of the active contracts covering today.
     */
    public function occupiedMonthlyRentCentimes(): int
    {
        return (int) RentalContract::query()
            ->whereIn('unit_id', $this->units()->select('id'))
            ->covering(today())
            ->sum('monthly_rent_centimes');
    }

    public function isOccupied(): bool
    {
        return $this->units->contains(fn (Unit $unit): bool => $unit->status === UnitStatus::Occupied);
    }
}
