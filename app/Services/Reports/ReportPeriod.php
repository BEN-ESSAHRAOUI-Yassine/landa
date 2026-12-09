<?php

namespace App\Services\Reports;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Inclusive date range used by the dashboard and financial reports.
 *
 * Presets keep the date semantics identical across screens, and an invalid
 * custom range falls back to the current month instead of failing.
 */
final readonly class ReportPeriod
{
    public function __construct(
        public CarbonImmutable $start,
        public CarbonImmutable $end,
        public string $preset,
    ) {}

    public static function fromInputs(?string $preset, ?string $from = null, ?string $to = null): self
    {
        $preset = in_array($preset, self::presets(), true) ? $preset : 'current_month';

        return match ($preset) {
            'previous_month' => new self(
                CarbonImmutable::now()->subMonthNoOverflow()->startOfMonth(),
                CarbonImmutable::now()->subMonthNoOverflow()->endOfMonth(),
                $preset,
            ),
            'current_quarter' => new self(
                CarbonImmutable::now()->startOfQuarter(),
                CarbonImmutable::now()->endOfQuarter(),
                $preset,
            ),
            'current_year' => new self(
                CarbonImmutable::now()->startOfYear(),
                CarbonImmutable::now()->endOfYear(),
                $preset,
            ),
            'custom' => self::custom($from, $to),
            default => new self(
                CarbonImmutable::now()->startOfMonth(),
                CarbonImmutable::now()->endOfMonth(),
                'current_month',
            ),
        };
    }

    public static function forYear(int $year): self
    {
        $start = CarbonImmutable::create($year, 1, 1)->startOfYear();

        return new self($start, $start->endOfYear(), 'current_year');
    }

    public static function trailingMonths(int $months, ?CarbonInterface $end = null): self
    {
        $months = max(1, $months);
        $end = $end !== null
            ? CarbonImmutable::instance($end)->endOfMonth()
            : CarbonImmutable::now()->endOfMonth();
        $start = $end->startOfMonth()->subMonthsNoOverflow($months - 1);

        return new self($start, $end, 'custom');
    }

    /**
     * @return array<int, string>
     */
    public static function presets(): array
    {
        return [
            'current_month',
            'previous_month',
            'current_quarter',
            'current_year',
            'custom',
        ];
    }

    public function label(): string
    {
        return $this->start->translatedFormat('d M Y').' — '.$this->end->translatedFormat('d M Y');
    }

    public function months(): int
    {
        return (int) $this->start->startOfMonth()->diffInMonths($this->end->startOfMonth()) + 1;
    }

    private static function custom(?string $from, ?string $to): self
    {
        if ($from === null || $to === null || $from === '' || $to === '') {
            return new self(
                CarbonImmutable::now()->startOfMonth(),
                CarbonImmutable::now()->endOfMonth(),
                'current_month',
            );
        }

        try {
            $start = CarbonImmutable::parse($from)->startOfDay();
            $end = CarbonImmutable::parse($to)->endOfDay();
        } catch (\Throwable) {
            return new self(
                CarbonImmutable::now()->startOfMonth(),
                CarbonImmutable::now()->endOfMonth(),
                'current_month',
            );
        }

        if ($end->lessThan($start)) {
            return new self(
                CarbonImmutable::now()->startOfMonth(),
                CarbonImmutable::now()->endOfMonth(),
                'current_month',
            );
        }

        return new self($start, $end, 'custom');
    }
}
