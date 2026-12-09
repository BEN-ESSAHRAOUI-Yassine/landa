<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Stores a decimal(14,2) MAD amount in the database while exposing integer
 * minor units (centimes) to the application.
 *
 * bcmath is used so no binary floating point value is involved.
 *
 * @implements CastsAttributes<int|null, int|null>
 */
class MoneyCast implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?int
    {
        $numeric = is_string($value) ? trim($value) : (string) $value;

        if ($numeric === '' || ! is_numeric($numeric)) {
            return null;
        }

        return (int) bcmul($numeric, '100', 0);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, string|null>
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): array
    {
        if ($value === null) {
            return [$key => null];
        }

        return [$key => bcdiv((string) $value, '100', 2)];
    }
}
