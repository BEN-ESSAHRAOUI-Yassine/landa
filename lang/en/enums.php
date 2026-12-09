<?php

return [

    'property_types' => [
        'apartment' => 'Apartment',
        'house' => 'House',
        'commercial_space' => 'Commercial space',
        'office' => 'Office',
        'building' => 'Building',
        'other' => 'Other',
    ],

    'unit_statuses' => [
        'vacant' => 'Vacant',
        'occupied' => 'Occupied',
        'inactive' => 'Inactive',
    ],

    'contract_statuses' => [
        'draft' => 'Draft',
        'active' => 'Active',
        'completed' => 'Completed',
        'terminated' => 'Terminated',
    ],

    'payment_frequencies' => [
        'monthly' => 'Monthly',
    ],

    'rent_charge_statuses' => [
        'paid' => 'Paid',
        'partially_paid' => 'Partially paid',
        'unpaid' => 'Unpaid',
        'overdue' => 'Overdue',
    ],

    'payment_methods' => [
        'cash' => 'Cash',
        'bank_transfer' => 'Bank transfer',
        'cheque' => 'Cheque',
        'other' => 'Other',
    ],

    'rent_payment_statuses' => [
        'valid' => 'Valid',
        'void' => 'Void',
    ],

    'utility_types' => [
        'electricity' => 'Electricity',
        'water' => 'Water',
    ],

    'utility_meter_statuses' => [
        'active' => 'Active',
        'inactive' => 'Inactive',
    ],

    'utility_bill_statuses' => [
        'unpaid' => 'Unpaid',
        'partially_paid' => 'Partially paid',
        'paid' => 'Paid',
        'overdue' => 'Overdue',
        'unknown_amount' => 'Unknown amount',
    ],

    'utility_payment_statuses' => [
        'valid' => 'Valid',
        'void' => 'Void',
    ],

    'document_categories' => [
        'contract' => 'Rental contract',
        'rent_receipt' => 'Rent receipt',
        'electricity_invoice' => 'Electricity invoice',
        'water_invoice' => 'Water invoice',
        'utility_payment_receipt' => 'Utility payment receipt',
        'expense_receipt' => 'Expense receipt',
        'meter_reading_photo' => 'Meter reading photo',
        'property_photo' => 'Property photo',
        'other' => 'Other',
    ],

    'payment_component_kinds' => [
        'rent' => 'Rent',
        'water' => 'Included water',
        'electricity' => 'Included electricity',
        'internet' => 'Internet',
        'maintenance' => 'Maintenance',
        'other' => 'Other',
    ],

    'bill_allocation_methods' => [
        'equal' => 'Equal split',
        'percentage' => 'Percentage',
        'fixed' => 'Fixed amount',
        'custom' => 'Custom',
    ],

    'tenant_payment_statuses' => [
        'valid' => 'Valid',
        'void' => 'Void',
    ],

    'bill_allocation_statuses' => [
        'unpaid' => 'Unpaid',
        'partially_paid' => 'Partially paid',
        'paid' => 'Paid',
        'overdue' => 'Overdue',
    ],

];
