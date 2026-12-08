<?php

namespace App\Enums;

enum UnitStatus: string
{
    case Vacant = 'vacant';
    case Occupied = 'occupied';
    case Inactive = 'inactive';

    public function label(): string
    {
        return __('enums.unit_statuses.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Vacant => 'blue',
            self::Occupied => 'green',
            self::Inactive => 'zinc',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
