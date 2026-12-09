<?php

namespace App\Support;

/**
 * Formats non-monetary quantities such as meter readings and consumption.
 */
final class Quantity
{
    public static function format(?float $value, int $precision = 3): string
    {
        if ($value === null) {
            return '—';
        }

        $formatted = number_format($value, $precision, ',', "\u{202F}");
        $formatted = rtrim(rtrim($formatted, '0'), ',');

        return $formatted === '' ? '0' : $formatted;
    }
}
