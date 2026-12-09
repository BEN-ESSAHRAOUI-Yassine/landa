<?php

namespace App\Enums;

enum UtilityPaymentStatus: string
{
    case Valid = 'valid';
    case Void = 'void';

    public function label(): string
    {
        return __('enums.utility_payment_statuses.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Valid => 'green',
            self::Void => 'zinc',
        };
    }
}
