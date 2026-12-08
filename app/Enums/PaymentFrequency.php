<?php

namespace App\Enums;

enum PaymentFrequency: string
{
    case Monthly = 'monthly';

    public function label(): string
    {
        return __('enums.payment_frequencies.'.$this->value);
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
