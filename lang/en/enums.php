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

];
