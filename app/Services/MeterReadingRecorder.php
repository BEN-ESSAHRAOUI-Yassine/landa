<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\MeterReading;
use App\Models\UtilityMeter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Records and corrects meter readings.
 *
 * Readings are append-only: a new reading must be dated after the latest one
 * and cannot be lower than it. Corrections keep the original row and append an
 * audit entry so consumption history stays traceable.
 */
final class MeterReadingRecorder
{
    /**
     * @param  array{reading_date: string, reading_value: float|int|string, notes?: string|null}  $attributes
     */
    public function record(UtilityMeter $meter, array $attributes): MeterReading
    {
        $readingDate = Carbon::parse($attributes['reading_date'])->startOfDay();
        $value = $this->normalizeValue($attributes['reading_value']);

        if ($value === null) {
            throw ValidationException::withMessages([
                'reading_value' => __('utilities.invalid_reading'),
            ]);
        }

        $latest = $meter->latestReading();

        if ($latest !== null) {
            if ($readingDate->lessThanOrEqualTo($latest->reading_date)) {
                throw ValidationException::withMessages([
                    'reading_date' => __('utilities.reading_not_chronological'),
                ]);
            }

            if ($value < $latest->reading_value) {
                throw ValidationException::withMessages([
                    'reading_value' => __('utilities.reading_lower_than_previous'),
                ]);
            }
        }

        return DB::transaction(function () use ($meter, $readingDate, $value, $attributes): MeterReading {
            $reading = $meter->readings()->create([
                'reading_date' => $readingDate->toDateString(),
                'reading_value' => $value,
                'notes' => $attributes['notes'] ?? null,
            ]);

            AuditLog::record('meter_reading.recorded', $reading, null, [
                'utility_meter_id' => $meter->id,
                'reading_date' => $readingDate->toDateString(),
                'reading_value' => $value,
            ]);

            return $reading;
        });
    }

    /**
     * @param  array{reading_value: float|int|string, notes?: string|null}  $attributes
     */
    public function correct(MeterReading $reading, array $attributes): MeterReading
    {
        $value = $this->normalizeValue($attributes['reading_value']);

        if ($value === null) {
            throw ValidationException::withMessages([
                'reading_value' => __('utilities.invalid_reading'),
            ]);
        }

        $previous = $reading->previousReading();
        $next = $reading->nextReading();

        if ($previous !== null && $value < $previous->reading_value) {
            throw ValidationException::withMessages([
                'reading_value' => __('utilities.reading_lower_than_previous'),
            ]);
        }

        if ($next !== null && $value > $next->reading_value) {
            throw ValidationException::withMessages([
                'reading_value' => __('utilities.reading_higher_than_next'),
            ]);
        }

        $oldValue = $reading->reading_value;

        DB::transaction(function () use ($reading, $value, $attributes, $oldValue): void {
            $reading->forceFill([
                'reading_value' => $value,
                'notes' => $attributes['notes'] ?? $reading->notes,
            ])->save();

            AuditLog::record('meter_reading.corrected', $reading, null, [
                'utility_meter_id' => $reading->utility_meter_id,
                'reading_date' => $reading->reading_date->toDateString(),
                'old_value' => $oldValue,
                'new_value' => $value,
            ]);
        });

        return $reading;
    }

    private function normalizeValue(float|int|string $value): ?float
    {
        if (is_string($value)) {
            $value = str_replace([' ', "\u{00A0}", "\u{202F}", ','], ['', '', '', '.'], $value);
        }

        if (! is_numeric($value) || (float) $value < 0) {
            return null;
        }

        return round((float) $value, 3);
    }
}
