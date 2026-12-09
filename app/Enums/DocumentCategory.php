<?php

namespace App\Enums;

enum DocumentCategory: string
{
    case Contract = 'contract';
    case RentReceipt = 'rent_receipt';
    case ElectricityInvoice = 'electricity_invoice';
    case WaterInvoice = 'water_invoice';
    case UtilityPaymentReceipt = 'utility_payment_receipt';
    case ExpenseReceipt = 'expense_receipt';
    case MeterReadingPhoto = 'meter_reading_photo';
    case PropertyPhoto = 'property_photo';
    case Other = 'other';

    public function label(): string
    {
        return __('enums.document_categories.'.$this->value);
    }

    public function icon(): string
    {
        return match ($this) {
            self::Contract => 'document-text',
            self::RentReceipt => 'banknotes',
            self::ElectricityInvoice => 'bolt',
            self::WaterInvoice => 'beaker',
            self::UtilityPaymentReceipt => 'receipt-percent',
            self::ExpenseReceipt => 'receipt-refund',
            self::MeterReadingPhoto => 'camera',
            self::PropertyPhoto => 'photo',
            self::Other => 'document',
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
