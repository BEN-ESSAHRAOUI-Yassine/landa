<?php

namespace App\Enums;

enum BillAllocationStatus: string
{
    case Unpaid = 'unpaid';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';
    case Overdue = 'overdue';

    public function label(): string
    {
        return __('enums.bill_allocation_statuses.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Paid => 'green',
            self::PartiallyPaid => 'amber',
            self::Overdue => 'red',
            self::Unpaid => 'zinc',
        };
    }
}
