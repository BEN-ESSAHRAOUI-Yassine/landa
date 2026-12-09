<?php

namespace App\Enums;

enum TenantPaymentStatus: string
{
    case Valid = 'valid';
    case Void = 'void';

    public function label(): string
    {
        return __('enums.tenant_payment_statuses.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Valid => 'green',
            self::Void => 'red',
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
