<?php

namespace App\Enums;

enum UtilityType: string
{
    case Electricity = 'electricity';
    case Water = 'water';

    public function label(): string
    {
        return __('enums.utility_types.'.$this->value);
    }

    public function unit(): string
    {
        return match ($this) {
            self::Electricity => 'kWh',
            self::Water => 'm³',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Electricity => 'bolt',
            self::Water => 'beaker',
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
