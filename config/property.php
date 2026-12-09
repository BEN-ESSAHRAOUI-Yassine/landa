<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Currency
    |--------------------------------------------------------------------------
    |
    | All monetary values are stored as integer centimes. One MAD equals one
    | hundred centimes. The symbol is used for display only; the currency
    | code is used in exports and reports.
    |
    */

    'currency' => [
        'code' => env('PROPERTY_CURRENCY', 'MAD'),
        'symbol' => env('PROPERTY_CURRENCY_SYMBOL', 'DH'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Locales
    |--------------------------------------------------------------------------
    |
    | The interface ships in French by default. English is the fallback and
    | Arabic is prepared for a future right-to-left interface.
    |
    */

    'locales' => [
        'fr' => 'Français',
        'en' => 'English',
        'ar' => 'العربية',
    ],

    'rtl_locales' => ['ar'],

    /*
    |--------------------------------------------------------------------------
    | Rent defaults
    |--------------------------------------------------------------------------
    |
    | A due day between 1 and 28 avoids month-end ambiguity.
    |
    */

    'default_rent_due_day' => (int) env('PROPERTY_DEFAULT_RENT_DUE_DAY', 5),

    /*
    |--------------------------------------------------------------------------
    | Initial owner
    |--------------------------------------------------------------------------
    |
    | The owner account is created through the `app:create-owner` command.
    | Passwords are never stored in configuration; the command reads
    | OWNER_PASSWORD from the environment or prompts for it.
    |
    */

    'owner' => [
        'name' => env('OWNER_NAME'),
        'email' => env('OWNER_EMAIL'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Document storage
    |--------------------------------------------------------------------------
    |
    | Uploaded documents are stored on a private disk and served through
    | authenticated controller routes only.
    |
    */

    'documents' => [
        'disk' => env('PROPERTY_DOCUMENT_DISK', 'local'),
        'path' => 'documents',
        'max_kilobytes' => (int) env('PROPERTY_UPLOAD_MAX_KB', 10240),
        'allowed_extensions' => ['pdf', 'jpg', 'jpeg', 'png', 'webp'],
        'allowed_mimes' => [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'image/webp',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Backups
    |--------------------------------------------------------------------------
    */

    'backups' => [
        'disk' => env('PROPERTY_BACKUP_DISK', 'local'),
        'path' => 'backups',
        'version' => 1,
        'database_path' => env('PROPERTY_BACKUP_DATABASE_PATH'),
        'documents_path' => env('PROPERTY_BACKUP_DOCUMENTS_PATH'),
        'max_upload_kilobytes' => (int) env('PROPERTY_BACKUP_MAX_UPLOAD_KB', 512000),
        'max_restore_bytes' => (int) env('PROPERTY_BACKUP_MAX_RESTORE_MB', 1024) * 1024 * 1024,
    ],

];
