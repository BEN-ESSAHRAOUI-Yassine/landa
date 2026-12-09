<?php

namespace App\Models;

use Database\Factories\MeterReadingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $utility_meter_id
 * @property Carbon $reading_date
 * @property float $reading_value
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read UtilityMeter $meter
 */
#[Fillable([
    'utility_meter_id',
    'reading_date',
    'reading_value',
    'notes',
])]
class MeterReading extends Model
{
    /** @use HasFactory<MeterReadingFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reading_date' => 'date',
            'reading_value' => 'float',
        ];
    }

    /**
     * @return BelongsTo<UtilityMeter, $this>
     */
    public function meter(): BelongsTo
    {
        return $this->belongsTo(UtilityMeter::class, 'utility_meter_id');
    }

    /**
     * @return HasMany<Document, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function previousReading(): ?MeterReading
    {
        return $this->meter->previousReadingFor($this);
    }

    public function nextReading(): ?MeterReading
    {
        return $this->meter->readings()
            ->whereDate('reading_date', '>', $this->reading_date->toDateString())
            ->oldest('reading_date')
            ->oldest('id')
            ->first();
    }

    public function consumption(): ?float
    {
        $previous = $this->previousReading();

        if ($previous === null) {
            return null;
        }

        return round($this->reading_value - $previous->reading_value, 3);
    }
}
