<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Immutable monetary value stored as integer centimes.
 *
 * One MAD equals one hundred centimes. Amounts are never handled as binary
 * floating point values, and formatting does not depend on the intl
 * extension being installed.
 */
final readonly class Money
{
    public function __construct(public int $centimes) {}

    public static function fromCentimes(int $centimes): self
    {
        return new self($centimes);
    }

    /**
     * Parse an amount expressed in major units, for example "1 234,56".
     *
     * @throws InvalidArgumentException when the value is not a valid amount
     */
    public static function fromMajorUnits(int|string $amount): self
    {
        $normalized = preg_replace('/[\s\x{00A0}\x{202F}]/u', '', (string) $amount) ?? '';

        if (! preg_match('/^(-)?(\d+)(?:[.,](\d{1,2}))?$/', $normalized, $matches)) {
            throw new InvalidArgumentException("Invalid monetary amount [{$amount}].");
        }

        $sign = $matches[1] === '-' ? -1 : 1;
        $units = (int) $matches[2];
        $fraction = (int) str_pad($matches[3] ?? '', 2, '0', STR_PAD_RIGHT);

        return new self($sign * ($units * 100 + $fraction));
    }

    public static function tryFromMajorUnits(int|string $amount): ?self
    {
        try {
            return self::fromMajorUnits($amount);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    /**
     * Format an amount in centimes, displaying an explicit label when the
     * amount is unknown (null) instead of silently showing zero.
     */
    public static function formatCentimes(?int $centimes, bool $withCurrency = true): string
    {
        if ($centimes === null) {
            return __('common.amount_unknown');
        }

        return self::fromCentimes($centimes)->format($withCurrency);
    }

    public function format(bool $withCurrency = true): string
    {
        $sign = $this->centimes < 0 ? '-' : '';
        $absolute = abs($this->centimes);

        $formatted = $sign
            .number_format(intdiv($absolute, 100), 0, ',', "\u{202F}")
            .','
            .str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);

        if (! $withCurrency) {
            return $formatted;
        }

        return $formatted."\u{202F}".(string) config('property.currency.symbol', 'DH');
    }

    /**
     * Return the amount in major units using a dot as decimal separator.
     * This representation is suitable for exports and machine-readable files.
     */
    public function toMajorUnits(): string
    {
        $sign = $this->centimes < 0 ? '-' : '';
        $absolute = abs($this->centimes);

        return sprintf('%s%d.%02d', $sign, intdiv($absolute, 100), $absolute % 100);
    }

    public function add(self $other): self
    {
        return new self($this->centimes + $other->centimes);
    }

    public function subtract(self $other): self
    {
        return new self($this->centimes - $other->centimes);
    }

    public function isZero(): bool
    {
        return $this->centimes === 0;
    }

    public function isNegative(): bool
    {
        return $this->centimes < 0;
    }

    public function equals(self $other): bool
    {
        return $this->centimes === $other->centimes;
    }
}
