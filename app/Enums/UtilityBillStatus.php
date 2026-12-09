<?php

namespace App\Enums;

enum UtilityBillStatus: string
{
    case Unpaid = 'unpaid';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';
    case Overdue = 'overdue';
    case UnknownAmount = 'unknown_amount';

    public function label(): string
    {
        return __('enums.utility_bill_statuses.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Paid => 'green',
            self::PartiallyPaid => 'amber',
            self::Unpaid => 'zinc',
            self::Overdue => 'red',
            self::UnknownAmount => 'blue',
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
