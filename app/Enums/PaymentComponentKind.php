<?php

namespace App\Enums;

enum PaymentComponentKind: string
{
    case Rent = 'rent';
    case Water = 'water';
    case Electricity = 'electricity';
    case Internet = 'internet';
    case Maintenance = 'maintenance';
    case Other = 'other';

    public function label(): string
    {
        return __('enums.payment_component_kinds.'.$this->value);
    }

    public function isUtility(): bool
    {
        return in_array($this, [self::Water, self::Electricity], true);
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
