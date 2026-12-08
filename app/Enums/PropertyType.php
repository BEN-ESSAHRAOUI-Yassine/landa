<?php

namespace App\Enums;

enum PropertyType: string
{
    case Apartment = 'apartment';
    case House = 'house';
    case CommercialSpace = 'commercial_space';
    case Office = 'office';
    case Building = 'building';
    case Other = 'other';

    public function label(): string
    {
        return __('enums.property_types.'.$this->value);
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
