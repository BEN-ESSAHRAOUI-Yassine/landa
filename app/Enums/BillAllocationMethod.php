<?php

namespace App\Enums;

enum BillAllocationMethod: string
{
    case Equal = 'equal';
    case Percentage = 'percentage';
    case Fixed = 'fixed';
    case Custom = 'custom';

    public function label(): string
    {
        return __('enums.bill_allocation_methods.'.$this->value);
    }

    public function requiresKnownAmount(): bool
    {
        return in_array($this, [self::Equal, self::Percentage], true);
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
