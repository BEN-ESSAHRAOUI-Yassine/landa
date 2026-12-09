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

## Financial model

The application does not generate rent obligations automatically. The landlord
controls the financial records through three separate concepts:

- **Tenant payments** — money actually received, optionally split into
  components (rent, included water/electricity, internet, maintenance, other).
  Components classify the same money and never add to it.
- **Bills** — actual supplier/property expenses, with an optional amount
  (unknown amounts are `NULL`), category, supplier, period and due date.
- **Bill allocations** — charges explicitly assigned to selected tenants, with
  equal, percentage, fixed or custom shares. Allocations may be paid in several
  installments through tenant payment components.

Included utility contributions never create automatic debts, supplier bills and
tenant allocations are reported separately, and no report double-counts a
payment or a bill. Monetary columns use `decimal(14,2)` MAD with exact
`bcmath` conversion.

## Core modules

> **Note:** the rent, utility-bill and general-expense descriptions in the
> historical Phase 3–5 sections below were replaced by the flexible financial
> model above. The current screens are **Tenant payments**, **Bills and
> expenses**, and **Bill categories**.

Phase 2 introduces the property portfolio:

- **Properties and units** — create, view, edit and archive buildings or
  standalone properties, then manage their rentable units. Property detail
  pages show the current tenant of every unit and a monthly rent summary.
- **Tenants** — create, view, edit and archive tenants, with their full
  contract history on the detail page.
- **Rental contracts** — link a tenant to a unit, record rent, deposit, due
  day and dates, then activate, complete or terminate the contract. Contract
  lists are searchable and filterable by status.

Records are archived instead of deleted so history is preserved. A property,
unit or tenant cannot be archived while an active contract exists. Two active
contracts covering the same unit require an explicit overlap confirmation.

Phase 3 introduces rent accounting:

- **Rent charges** — generate the monthly charge of every active contract for
  a chosen billing month, with a preview, duplicate prevention and an explicit
  report of skipped contracts. The rent amount is snapshotted on the charge.
- **Rent payments** — record cash, bank transfer, cheque or other payments,
  including multiple partial payments per charge. Overpayments are refused.
- **Statuses and history** — charges are derived as unpaid, partially paid,
  overdue or fully paid. Payments are voided with a mandatory reason instead of
  being deleted, and the charge page shows the resulting audit trail.

Phase 4 introduces utilities:

- **Meters and readings** — manage electricity and water meters for a property
  or a unit, then record chronological readings. Consumption is derived from the
  previous reading, corrections are audited, and each meter shows its total and
  last twelve months of consumption.
- **Utility bills** — record invoices with optional consumption, fees and a
  nullable amount while the invoice is not known yet. Bills can be filtered by
  type, status, property and month.
- **Utility payments** — record full or partial payments, refuse overpayments
  and payments against unknown amounts, and void a payment with a mandatory
  reason. Balances and statuses are derived, with an audit trail.

Phase 5 introduces general expenses:

- **Expense categories** — manage unlimited custom categories with an optional
  description, icon and colour. Categories are archived and restored instead of
  deleted, names are unique regardless of case, and a category can be created
  directly from the expense form.
- **General expenses** — record repairs, maintenance, insurance, taxes and other
  portfolio costs against a property, a unit or the whole portfolio. Amounts may
  be left unknown, and the Paid checkbox is independent from the amount: an
  unknown-amount expense can still be paid, with an optional payment date,
  method and reference.
- **Totals and filters** — unknown amounts are counted separately and excluded
  from monetary totals. Expenses are searchable and filterable by category,
  payment status, amount state, property, month and archive state.

Phase 6 introduces documents:

- **Document center** — upload PDFs, JPG, PNG and WEBP files with a category,
  description and optional links to a property, unit, tenant, contract, rent
  charge or payment, utility bill or payment, expense or meter reading.
- **Private storage** — files are stored on the private `local` disk with
  generated names, validated by extension, MIME type and size, and served only
  through authenticated download and preview routes. Storage paths are never
  exposed in the interface.
- **Preview and attachment flows** — images are previewed inline, PDFs open in
  the browser, and attached documents appear on property, contract, rent charge,
  utility bill and expense pages. Deletion requires confirmation and writes an
  audit entry.

Phase 7 introduces the dashboard and financial reports:

- **Portfolio dashboard** — real KPIs for properties, occupied and vacant units,
  active contracts, expected and collected rent, outstanding balances, utility
  payments, expenses, net cash flow, collection rate and unknown-amount counts.
  Month, quarter or year presets and a property filter drive every figure.
- **Cash and obligation bases** — cash figures use validated payment dates;
  obligation and invoice figures use charge months and bill issue dates. The two
  bases are labelled separately and never mixed.
- **Reports** — rent, utility, expense, property-performance and annual reports
  with per-property, per-tenant, per-category and monthly breakdowns, collection
  rate, outstanding balances, real consumption and unknown-amount handling.
- **Charts and activity lists** — charts are rendered from filtered database
  data, with recent payments, expenses, documents, overdue rent, unpaid utility
  bills and upcoming due dates on the dashboard.

Phase 8 introduces exports:

- **Excel and CSV data exports** — properties, tenants, contracts, rent charges
  and payments, utility meters/readings/bills/payments, expense categories,
  expenses and a monthly financial summary, with date, property, category and
  utility-type filters.
- **PDF reports** — monthly and annual portfolio summaries, property reports,
  tenant rent statements, rent receipts, utility summaries and expense reports.
- **Server-side generation** — no new dependencies: XLSX workbooks are written
  directly with ZipArchive, CSV uses native streams, and PDFs are generated with
  a small built-in PDF writer. Amounts are formatted in MAD, unknown amounts use
  an explicit label, and each file includes the applied context and generation
  date.

Phase 9 introduces complete backups and restore:

- **Complete archives** — each ZIP backup contains a consistent SQLite snapshot,
  every private document and a manifest with version, creation time, sizes and
  SHA-256 checksums.
- **Secure restore** — restore requires explicit confirmation, validates the
  manifest, archive paths and checksums, rejects traversal and disallowed file
  types, checks SQLite integrity, and always creates a safety backup before
  replacing live data.
- **Backup management** — create, download, restore or delete backups from the
  application. Existing archives can be restored, or an external ZIP can be
  uploaded after validation.
- **Off-site guidance** — the interface records the local backup folder and warns
  that copies must be kept on a separate drive or off-site storage.

## Demo data

In the local and development environments, seed a realistic example portfolio
with:

```bash
php artisan db:seed
```

The demo seeder creates three properties, six units, four tenants and five
contracts in different statuses, then generates three months of rent charges
with a mix of full, partial and unpaid payments. It also creates electricity and
water meters with readings, bills and utility payments, plus a set of expense
categories and general expenses covering known and unknown amounts. It is
idempotent and never creates the owner account. It is not run in production or
test environments.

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

Document management is implemented: uploads are stored on the private `local`
disk and served through authenticated routes only. The maximum upload size is
configured with `PROPERTY_UPLOAD_MAX_KB` (10 MB by default), and the disk can be
changed with `PROPERTY_DOCUMENT_DISK`. Validate the `storage/app/private`
directory is writable and included in backups.

Backups are generated from the application and stored under
`storage/app/private/backups` by default. They include the SQLite database,
private documents and a checksummed manifest. Copy these archives to an external
drive or off-site storage regularly: a backup on the same disk does not protect
against hardware failure. Restore requires a file-based SQLite database; the
in-memory test database is not restorable by design.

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

## Security checklist

- Serve the application over HTTPS when it is reachable beyond localhost, and
  restrict access with a firewall or reverse proxy.
- Keep `APP_DEBUG=false` and a strong `APP_KEY` in production.
- Public registration, email verification and email password reset are
  intentionally disabled. Create exactly one owner account.
- Use a long owner password and enable two-factor authentication and passkeys
  from the security settings.
- Documents and backups live on the private disk and are served only through
  authenticated routes; never expose `storage/` publicly.
- Keep `PROPERTY_UPLOAD_MAX_KB` and `PROPERTY_BACKUP_MAX_UPLOAD_KB` at sensible
  limits for your host.
- Copy backup archives to an external drive or off-site storage.
- Run `composer test` before deploying: it checks formatting, static analysis
  and the full Pest suite.

## Troubleshooting

- If the interface returns an "Unable to locate file in Vite manifest" error,
  run `npm run build` for production or `npm run dev` for local development.
- Ensure `storage/` and `bootstrap/cache/` are writable by the web server.
- If a backup restore is refused, confirm that the application uses a
  file-based SQLite database and that the ZIP manifest is intact.
- Clear compiled state after configuration changes with
  `php artisan optimize:clear`.

## Deployment notes

- Point the web server document root at `public/`.
- Set `APP_ENV=production`, `APP_DEBUG=false` and a strong `APP_KEY`.
- Run `php artisan migrate --force`, `npm run build` and
  `php artisan optimize` during deployment.
- Keep `storage/` and `database/database.sqlite` outside version control and
  include them in server backups.
- Laravel Cloud, Forge or any standard PHP host can run the application.

## Project status

Phases 1, 2, 3, 4, 5, 6, 7, 8, 9 and 10 are implemented:

- foundation: single-owner authentication, French localization, navigation
  shell, dashboard and money utilities;
- core entities: properties, units, tenants and rental contracts with
  archival, search, filters, detail pages and overlap protection;
- rent accounting: monthly charge generation, partial and full payments,
  derived statuses, voiding with a reason and an audit trail;
- utilities: electricity and water meters, chronological readings and
  consumption, utility bills with optional amounts, payments, balances,
  statuses and an audit trail;
- general expenses: dynamic categories, inline category creation, archival,
  expenses with nullable amounts, an independent Paid checkbox, payment
  metadata, filters, totals that exclude unknown amounts and an audit trail;
- documents: private uploads, secure downloads and previews, metadata and
  record links, attachment panels on related pages, search, filters, deletion
  with confirmation and an audit trail;
- dashboard and reports: portfolio KPIs, cash versus obligation bases, rent,
  utility, expense, performance and annual reports, real charts and activity
  lists;
- exports: Excel and CSV datasets plus PDF portfolio, property, tenant, receipt,
  utility and expense reports, with server-side generation and filters;
- backup and restore: complete checksummed ZIP archives of the SQLite database
  and private documents, validated and safety-backed restore, download and
  deletion, with off-site storage guidance.

All phases are implemented, including the Phase 11 flexible financial model
(tenant payments with breakdowns, universal bills and manual tenant
allocations). The full Pest suite, Pint, PHPStan and the production frontend
build pass, and the main workflows were exercised in a real browser.

The authoritative requirements live in
`docs/OPENCODE_PROPERTY_MANAGER_SPEC.md`.
