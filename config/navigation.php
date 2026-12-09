<?php

/**
 * Application sidebar navigation.
 *
 * Items are rendered in the order defined here. An item whose route has not
 * been registered yet is displayed as a disabled "coming soon" entry, so the
 * interface never exposes a dead link.
 */
return [

    'groups' => [

        [
            'label' => 'navigation.groups.portfolio',
            'items' => [
                [
                    'label' => 'navigation.dashboard',
                    'route' => 'dashboard',
                    'match' => 'dashboard',
                    'icon' => 'home',
                ],
                [
                    'label' => 'navigation.properties',
                    'route' => 'properties.index',
                    'match' => 'properties.*|units.*',
                    'icon' => 'building-office-2',
                ],
                [
                    'label' => 'navigation.tenants',
                    'route' => 'tenants.index',
                    'match' => 'tenants.*',
                    'icon' => 'users',
                ],
                [
                    'label' => 'navigation.contracts',
                    'route' => 'contracts.index',
                    'match' => 'contracts.*',
                    'icon' => 'document-text',
                ],
            ],
        ],

        [
            'label' => 'navigation.groups.operations',
            'items' => [
                [
                    'label' => 'navigation.payments',
                    'route' => 'payments.index',
                    'match' => 'payments.*',
                    'icon' => 'banknotes',
                ],
                [
                    'label' => 'navigation.bills',
                    'route' => 'bills.index',
                    'match' => 'bills.*',
                    'icon' => 'document-currency-dollar',
                ],
                [
                    'label' => 'navigation.electricity',
                    'route' => 'electricity.index',
                    'match' => 'electricity.*',
                    'icon' => 'bolt',
                ],
                [
                    'label' => 'navigation.water',
                    'route' => 'water.index',
                    'match' => 'water.*',
                    'icon' => 'beaker',
                ],
            ],
        ],

        [
            'label' => 'navigation.groups.finance',
            'items' => [
                [
                    'label' => 'navigation.bill_categories',
                    'route' => 'bill-categories.index',
                    'match' => 'bill-categories.*',
                    'icon' => 'tag',
                ],
                [
                    'label' => 'navigation.documents',
                    'route' => 'documents.index',
                    'match' => 'documents.*',
                    'icon' => 'folder-open',
                ],
            ],
        ],

        [
            'label' => 'navigation.groups.insights',
            'items' => [
                [
                    'label' => 'navigation.reports',
                    'route' => 'reports.index',
                    'match' => 'reports.*',
                    'icon' => 'chart-bar',
                ],
                [
                    'label' => 'navigation.exports',
                    'route' => 'exports.index',
                    'match' => 'exports.*',
                    'icon' => 'arrow-down-tray',
                ],
            ],
        ],

        [
            'label' => 'navigation.groups.administration',
            'items' => [
                [
                    'label' => 'navigation.settings',
                    'route' => 'profile.edit',
                    'match' => 'profile.*|security.*|appearance.*',
                    'icon' => 'cog-6-tooth',
                ],
                [
                    'label' => 'navigation.backup',
                    'route' => 'backups.index',
                    'match' => 'backups.*',
                    'icon' => 'circle-stack',
                ],
            ],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Page titles
    |--------------------------------------------------------------------------
    |
    | Titles are resolved from the current route name so that page headings
    | and the document title stay localized.
    |
    */

    'titles' => [
        'dashboard' => 'navigation.dashboard',
        'properties.index' => 'navigation.properties',
        'properties.create' => 'properties.create',
        'properties.show' => 'properties.show',
        'properties.edit' => 'properties.edit',
        'units.create' => 'units.create',
        'units.edit' => 'units.edit',
        'tenants.index' => 'navigation.tenants',
        'tenants.create' => 'tenants.create',
        'tenants.show' => 'tenants.show',
        'tenants.edit' => 'tenants.edit',
        'contracts.index' => 'navigation.contracts',
        'contracts.create' => 'contracts.create',
        'contracts.show' => 'contracts.show',
        'contracts.edit' => 'contracts.edit',
        'payments.index' => 'navigation.payments',
        'payments.create' => 'payments.create_payment',
        'payments.show' => 'payments.payment_details',
        'payments.edit' => 'payments.edit_payment',
        'bills.index' => 'navigation.bills',
        'bills.create' => 'bills.create_bill',
        'bills.show' => 'bills.bill_details',
        'bills.edit' => 'bills.edit_bill',
        'bill-categories.index' => 'navigation.bill_categories',
        'electricity.index' => 'navigation.electricity',
        'electricity.meters.create' => 'utilities.create_meter',
        'electricity.meters.show' => 'utilities.meter_details',
        'electricity.meters.edit' => 'utilities.edit_meter',
        'water.index' => 'navigation.water',
        'water.meters.create' => 'utilities.create_meter',
        'water.meters.show' => 'utilities.meter_details',
        'water.meters.edit' => 'utilities.edit_meter',
        'documents.index' => 'navigation.documents',
        'documents.create' => 'documents.upload',
        'documents.show' => 'documents.document_details',
        'documents.edit' => 'documents.edit_document',
        'reports.index' => 'navigation.reports',
        'exports.index' => 'navigation.exports',
        'backups.index' => 'navigation.backup',
        'profile.edit' => 'common.profile',
        'appearance.edit' => 'common.appearance',
        'security.edit' => 'common.security',
    ],

];
