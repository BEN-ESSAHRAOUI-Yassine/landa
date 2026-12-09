<?php

namespace App\Models;

use App\Enums\ContractStatus;
use App\Enums\UnitStatus;
use Database\Factories\UnitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $property_id
 * @property string $name
 * @property string|null $floor
 * @property string|null $description
 * @property int|null $monthly_rent_centimes
 * @property UnitStatus $status
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Property $property
 * @property-read RentalContract|null $currentContract
 */
#[Fillable([
    'property_id',
    'name',
    'floor',
    'description',
    'monthly_rent_centimes',
    'status',
    'notes',
])]
class Unit extends Model
{
    /** @use HasFactory<UnitFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => UnitStatus::class,
            'monthly_rent_centimes' => 'integer',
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
     * @return HasMany<RentalContract, $this>
     */
    public function contracts(): HasMany
    {
        return $this->hasMany(RentalContract::class);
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
     * @return HasOne<RentalContract, $this>
     */
    public function currentContract(): HasOne
    {
        return $this->hasOne(RentalContract::class)
            ->where('status', ContractStatus::Active)
            ->whereDate('start_date', '<=', today())
            ->where(function ($query) {
                $query->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', today());
            })
            ->latestOfMany('start_date');
    }

    public function hasActiveContract(): bool
    {
        return $this->contracts()
            ->where('status', ContractStatus::Active)
            ->exists();
    }

    public function archive(): bool
    {
        if ($this->status === UnitStatus::Inactive || $this->hasActiveContract()) {
            return false;
        }

        $this->forceFill(['status' => UnitStatus::Inactive])->save();

        return true;
    }

    public function restore(): void
    {
        $this->forceFill(['status' => UnitStatus::Vacant])->save();
        $this->syncStatusFromContracts();
    }

    public function syncStatusFromContracts(): void
    {
        if ($this->status === UnitStatus::Inactive) {
            return;
        }

        $occupied = $this->contracts()
            ->where('status', ContractStatus::Active)
            ->covering(today())
            ->exists();

        $status = $occupied ? UnitStatus::Occupied : UnitStatus::Vacant;

        if ($this->status !== $status) {
            $this->forceFill(['status' => $status])->saveQuietly();
        }
    }
}
