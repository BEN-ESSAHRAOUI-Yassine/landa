<?php

namespace App\Services;

use App\Models\UtilityMeter;
use Illuminate\Support\Carbon;

/**
 * Builds monthly consumption series from consecutive meter readings.
 *
 * The first reading of a meter never invents consumption; consumption is only
 * attributed when an earlier reading exists.
 */
final class MeterConsumption
{
    /**
     * @return array<int, array{month: string, label: string, consumption: float}>
     */
    public function monthly(UtilityMeter $meter, int $months = 12): array
    {
        $months = max(1, $months);
        $readings = $meter->readings()
            ->orderBy('reading_date')
            ->orderBy('id')
            ->get();

        $buckets = [];
        $previous = null;

        foreach ($readings as $reading) {
            if ($previous !== null) {
                $key = $reading->reading_date->format('Y-m');
                $consumption = max(0, round($reading->reading_value - $previous->reading_value, 3));
                $buckets[$key] = ($buckets[$key] ?? 0) + $consumption;
            }

            $previous = $reading;
        }

        $series = [];
        $cursor = Carbon::now()->startOfMonth()->subMonths($months - 1);

        for ($index = 0; $index < $months; $index++) {
            $key = $cursor->format('Y-m');

            $series[] = [
                'month' => $key,
                'label' => $cursor->translatedFormat('M Y'),
                'consumption' => round($buckets[$key] ?? 0, 3),
            ];

            $cursor = $cursor->copy()->addMonth();
        }

        return $series;
    }

    /**
     * @param  array<int, array{consumption: float}>  $series
     */
    public function max(array $series): float
    {
        return max(0.001, max(array_map(fn (array $row): float => $row['consumption'], $series) ?: [0]));
    }

    public function total(UtilityMeter $meter): float
    {
        $readings = $meter->readings()->orderBy('reading_date')->orderBy('id')->get();
        $previous = null;
        $total = 0.0;

        foreach ($readings as $reading) {
            if ($previous !== null) {
                $total += max(0, $reading->reading_value - $previous->reading_value);
            }

            $previous = $reading;
        }

        return round($total, 3);
    }
}
