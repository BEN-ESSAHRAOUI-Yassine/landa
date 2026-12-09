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

];
