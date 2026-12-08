# Landa

Landa is a private, single-owner property and rental management application for
the Moroccan market. It is built with Laravel, Livewire and Flux, ships with a
French interface by default, and stores monetary values in Moroccan dirham
(MAD).

The application is not a multi-tenant SaaS: there is no public registration and
there is exactly one owner account, created from the command line.

## Stack

- PHP 8.3 and Laravel 13
- Livewire 4 and Flux UI 2 (free components)
- Laravel Fortify for authentication (login, two-factor authentication and
  passkeys; registration, email verification and email password reset are
  intentionally disabled)
- Tailwind CSS 4 and Vite
- Pest 4 for tests, Laravel Pint for formatting and PHPStan/Larastan for static
  analysis
- SQLite by default; MySQL can be used in production

The optional PHP `intl` extension is not required. Monetary formatting is
handled by `App\Support\Money` so the application works on a stock PHP build.

## Requirements

- PHP 8.3 or newer with the usual Laravel extensions (`pdo`, `mbstring`,
  `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`)
- Composer 2
- Node.js 22 or newer and npm
- SQLite (bundled with PHP) or a MySQL server

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Create the SQLite database file if it does not exist:

```bash
# macOS / Linux
touch database/database.sqlite

# Windows (PowerShell)
New-Item database/database.sqlite -ItemType File -Force
```

Run the migrations:

```bash
php artisan migrate
```

Alternatively, `composer setup` performs dependency installation, environment
file creation, key generation, migrations, and a frontend production build in
one step.

## Environment

`.env.example` already contains the application defaults:

- `APP_NAME=Landa`
- `APP_LOCALE=fr`, `APP_FALLBACK_LOCALE=en`, `APP_FAKER_LOCALE=fr_FR`
- `APP_TIMEZONE=Africa/Casablanca`
- `PROPERTY_CURRENCY=MAD` and `PROPERTY_CURRENCY_SYMBOL=DH`
- `PROPERTY_DEFAULT_RENT_DUE_DAY=5`
- private document uploads limited to 10 MB by default
- `MAIL_MAILER=log` (no email is sent)

Never commit a real `.env` file or real credentials.

## Create the owner account

Public registration is disabled. Create the single owner account with:

```bash
php artisan app:create-owner
```

The command prompts for the name, email address and a password of at least 12
characters containing letters and digits. It can also be run non-interactively:

```bash
php artisan app:create-owner \
  --name="Owner name" \
  --email="owner@example.com" \
  --password="a-long-random-password"
```

`OWNER_NAME`, `OWNER_EMAIL` and `OWNER_PASSWORD` may be set in `.env` instead of
passing options. If an owner already exists, the command fails unless `--force`
is passed, in which case the existing account is updated.

After signing in, the owner can change the password, enable two-factor
authentication and register passkeys from **Paramètres → Sécurité**.

## Run the application

For local development, run the Laravel server and the Vite dev server:

```bash
composer run dev
```

Or run them separately:

```bash
php artisan serve
npm run dev
```

Open the URL printed by `php artisan serve` (usually
`http://localhost:8000`). The login page is the only public screen; every other
page requires authentication.

Build production assets with:

```bash
npm run build
```

## Tests and quality checks

```bash
php artisan test                 # Pest test suite
vendor/bin/pint                  # format PHP code
vendor/bin/pint --test           # verify formatting without changing files
vendor/bin/phpstan analyse       # static analysis
composer test                    # formatting check, static analysis and tests
```

Tests use an in-memory SQLite database and do not touch the development
database.

## Money and dates

- All monetary values are stored as integer centimes (`1 MAD = 100 centimes`).
- `App\Support\Money` parses and formats amounts without floating point
  arithmetic. French formatting uses a narrow no-break space as the thousands
  separator and a comma as the decimal separator, for example
  `12 345,67 DH`.
- Unknown amounts are displayed as an explicit label instead of a misleading
  zero.
- Dates are rendered in the `Africa/Casablanca` time zone and the interface
  locale is French by default. Arabic is prepared for a future right-to-left
  interface.

## Documents and backups

Uploaded documents are stored on the private `local` disk and are never publicly
accessible. Document management, exports, backups and restore are scheduled for
later implementation phases; see `docs/OPENCODE_PROPERTY_MANAGER_SPEC.md`.

## Moving from SQLite to MySQL

Set the following values in `.env`, then run `php artisan migrate` against the
new database:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=landa
DB_USERNAME=landa
DB_PASSWORD=
```

Back up the SQLite database before switching if it already contains data.

## Deployment notes

- Point the web server document root at `public/`.
- Set `APP_ENV=production`, `APP_DEBUG=false` and a strong `APP_KEY`.
- Run `php artisan migrate --force`, `npm run build` and
  `php artisan optimize` during deployment.
- Keep `storage/` and `database/database.sqlite` outside version control and
  include them in server backups.
- Laravel Cloud, Forge or any standard PHP host can run the application.

## Project status

Phase 1 (foundation) is implemented: authentication cleanup, single-owner
bootstrap, French localization, navigation shell, dashboard, money utilities and
the first test suite. Property, tenant, contract, rent, utility, expense,
document, reporting, export and backup modules are added in later phases.

The authoritative requirements live in
`docs/OPENCODE_PROPERTY_MANAGER_SPEC.md`.
