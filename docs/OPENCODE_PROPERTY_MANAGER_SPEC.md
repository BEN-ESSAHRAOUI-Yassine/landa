# Property Manager --- Complete OpenCode Project Specification

**Document purpose:** This is the authoritative product and engineering
specification for building a private, single-user property and rental
management application.

**Primary user:** One landlord managing multiple properties and rental
units.

**Currency:** Moroccan Dirham (MAD / DH).

**Default interface language:** French, with architecture prepared for
Arabic (RTL) and English.

**Deployment target:** Local-first web application, initially running on
the owner's computer. The architecture must permit later deployment to a
private server without rewriting the application.

------------------------------------------------------------------------

# 0. Instructions to OpenCode

Act as a senior Laravel architect, product engineer, database designer,
security engineer, and UI/UX developer.

Read this entire document before changing the project. Treat it as the
source of truth for requirements.

## Mandatory workflow

1.  Inspect the existing directory and identify whether a project
    already exists.
2.  Do not overwrite or delete existing work without understanding it.
3.  Summarize the proposed architecture and implementation phases.
4.  Create or update the project incrementally.
5.  Implement real persistence, validation, authorization, calculations,
    uploads, exports, and tests. Do not deliver a static mockup.
6.  After every phase, run relevant automated tests, formatting, static
    analysis where configured, and production asset builds. Fix failures
    before proceeding.
7.  Keep `README.md`, `.env.example`, migrations, seeders, tests, and
    this specification aligned with the implementation.
8.  Do not claim a feature is complete unless it works end-to-end.
9.  If a requirement is ambiguous, choose the safest data-preserving
    behavior, document the decision, and continue. Ask the user only
    when a decision is genuinely blocking.
10. At completion, provide setup, run, test, backup, restore, and
    troubleshooting instructions.

Do not try to generate the entire system in one uncontrolled
code-generation pass. Build in the phases in Section 24.

------------------------------------------------------------------------

# 1. Product vision

Build a clean, reliable property management application for one landlord
who needs to manage:

-   Multiple buildings, properties, and rental units.
-   Tenants and historical rental contracts.
-   Monthly rent charges and rent collection.
-   Partial, full, and advance payments.
-   Electricity and water meters.
-   Historical meter readings and consumption.
-   Utility invoices and payments.
-   General property expenses with unlimited custom categories.
-   Expenses whose amount is not yet known, including expenses already
    marked as paid.
-   Receipts, invoices, contracts, and other documents.
-   Portfolio and per-property financial reports.
-   Excel, CSV, and PDF exports.
-   Complete backup and restore.

This is not a multi-tenant SaaS product. It is a private tool for one
landlord. Do not build tenant login, public registration, subscription
billing, or multi-organization SaaS features.

## Product principles

-   Financial accuracy is more important than visual effects.
-   Historical financial records must remain understandable and
    auditable.
-   Property, tenant, contract, charge, payment, invoice, and meter
    reading are distinct concepts.
-   Never infer that a bill is paid merely because a document exists.
-   Never infer that a payment happened merely because an amount was
    entered.
-   Unknown amounts must not be silently converted to zero.
-   All important operations must be validated on the server.
-   The UI must be easy for a non-accountant to use.

------------------------------------------------------------------------

# 2. Recommended technology and architecture

Use a conventional, maintainable Laravel monolith. Do not introduce
microservices.

## Required stack

-   Latest stable Laravel release compatible with the installed PHP
    version at project creation.
-   PHP version supported by that Laravel release; prefer PHP 8.3 or
    newer where supported.
-   Laravel Blade.
-   Livewire for interactive server-driven screens.
-   Tailwind CSS.
-   Alpine.js only for small client-side interactions where needed.
-   Vite for asset bundling.
-   Filament components or packages may be used selectively for
    high-quality tables, forms, filters, and reusable admin UI elements,
    provided they integrate cleanly with the chosen Laravel and Livewire
    versions. Do not install a full Filament admin panel if it conflicts
    with the intended custom application shell.
-   SQLite as the default local database.
-   Eloquent ORM.
-   Laravel migrations, seeders, factories, Form Requests, policies,
    validation, storage abstraction, queues where useful.
-   Pest or PHPUnit for automated tests; prefer Pest if compatible with
    the selected Laravel release.
-   Laravel Pint for PHP formatting.
-   PHPStan/Larastan where practical.
-   Chart.js or a compatible chart library for reports.
-   A maintained Excel export package compatible with Laravel.
-   A maintained PDF generation package compatible with Laravel.

Choose package versions based on compatibility with the latest stable
Laravel release available at setup time. Do not blindly copy old version
numbers from tutorials. Record chosen versions in `composer.json` and
`package.json`.

## Database strategy

Default to SQLite for easy local use. Keep database access through
Eloquent and migrations so the application can move to MySQL or
PostgreSQL later.

Do not use SQLite-specific raw SQL throughout the application. Isolate
any unavoidable driver-specific behavior.

## Architecture rules

Use a modular monolith with clear domain boundaries. Suggested
structure:

-   `app/Models`
-   `app/Enums`
-   `app/Http/Controllers`
-   `app/Http/Requests`
-   `app/Policies`
-   `app/Services`
-   `app/Actions`
-   `app/Support`
-   `app/Reports`
-   `app/Exports`
-   `app/Imports` if needed
-   `app/Livewire`
-   `app/Jobs` if needed
-   `app/Notifications` if needed

Organize domain-specific services and actions into subdirectories, for
example:

-   `app/Services/Rent`
-   `app/Services/Utilities`
-   `app/Services/Expenses`
-   `app/Services/Reports`
-   `app/Services/Backup`

Keep controllers and Livewire components thin. Put financial
calculations and multi-record operations in tested service/action
classes. Do not put business logic in Blade templates.

Use: - Form Request classes or equivalent validated Livewire form
objects. - Policies for authorization. - Enums for stable statuses and
types. - Database transactions for multi-step financial operations. -
Eloquent relationships and explicit foreign-key constraints. - Service
classes for report calculations and financial summaries. - Dedicated
export classes. - Dedicated document storage services. - Audit logging
for sensitive financial corrections and destructive actions.

Avoid overengineering. Do not introduce repositories for every model
without a clear benefit. Prefer straightforward Eloquent and focused
services.

------------------------------------------------------------------------

# 3. User, authentication, and access

There is one application owner.

Requirements:

-   Provide a secure login screen.
-   No public registration.
-   Create the initial owner account through a documented Artisan
    command or secure seeder using environment-provided credentials.
-   Do not commit real passwords or secrets.
-   Hash passwords using Laravel's supported password hashing.
-   Protect all application routes behind authentication.
-   Use CSRF protection and Laravel's standard security middleware.
-   Add logout.
-   Optional password change screen.
-   Do not add tenant accounts or roles unless needed internally for
    authorization structure.
-   Ensure uploaded documents and backup files are not publicly
    accessible.

If the app is deployed beyond localhost, document HTTPS, firewall,
strong credentials, and production storage requirements.

------------------------------------------------------------------------

# 4. Language, locale, currency, and dates

Initial defaults:

-   Locale: French (`fr`).
-   Currency code: `MAD`.
-   Currency display: `DH` or `MAD`, consistently.
-   Timezone: configurable; default `Africa/Casablanca`.
-   Display dates in a French-friendly format, such as `dd/mm/yyyy`.
-   Store timestamps consistently in the database and convert for
    display using the configured timezone.

Prepare translation files so English and Arabic can be added without
rewriting screens. Arabic must support RTL layout when enabled.

Do not hardcode visible text throughout components. Use Laravel
localization files for interface strings.

Money: - Store monetary amounts as integer centimes wherever
practical. - One MAD = 100 centimes. - Never use binary floating-point
values for money calculations. - Use a dedicated Money/value-object or
centralized money helper where useful. - Validate amounts and format
them consistently. - Do not silently round intermediate calculations.

------------------------------------------------------------------------

# 5. Main navigation and application shell

Create a polished responsive application shell.

Desktop: - Persistent collapsible sidebar. - Top bar with page title,
period context, and user menu. - Main content area with consistent
spacing.

Mobile: - Responsive sidebar/drawer or compact navigation. - Tables must
remain usable on narrow screens, using responsive cards or horizontal
scrolling as appropriate.

Navigation:

1.  Dashboard
2.  Properties
3.  Tenants
4.  Rental contracts
5.  Rent
6.  Electricity
7.  Water
8.  Utility bills
9.  Expenses
10. Expense categories
11. Documents & receipts
12. Reports
13. Exports
14. Settings
15. Backup & restore

UI requirements: - Professional, minimal, modern property-management
design. - Light theme by default; optional dark theme. - Clear
typography and visual hierarchy. - Neutral background, restrained accent
color, subtle borders. - Consistent spacing, buttons, badges, forms,
cards, and dialogs. - Accessible labels and keyboard behavior. -
Loading, error, success, and empty states. - Confirmation for
destructive or irreversible operations. - Search, sorting, pagination,
and filters for data tables. - Avoid decorative charts that do not
convey real database data. - All visible controls must perform real
actions.

------------------------------------------------------------------------

# 6. Dashboard

Build a portfolio dashboard whose figures are derived from real database
records.

## Filters

-   Month.
-   Year.
-   Custom date range where relevant.
-   All properties or one property.

## KPI cards

-   Total properties.
-   Occupied units.
-   Vacant units.
-   Active rental contracts.
-   Expected rent for selected period.
-   Rent collected for selected period.
-   Outstanding rent.
-   Paid electricity costs.
-   Paid water costs.
-   Paid general expenses.
-   Total known expenses paid.
-   Net cash flow.

Clearly label the basis of each metric. Do not mix invoiced amounts with
cash actually paid.

## Charts

-   Monthly rent collected.
-   Rent expected versus collected.
-   Electricity consumption over time.
-   Water consumption over time.
-   Electricity and water payments.
-   Income versus paid expenses.
-   Expenses by category.
-   Expenses by property.

## Lists and alerts

-   Recent rent payments.
-   Recent utility payments.
-   Recent general expenses.
-   Unpaid and overdue rent obligations.
-   Unpaid utility bills.
-   Upcoming rent due dates.
-   Recent documents.

Unknown-amount expenses: - Show in expense counts and payment-status
lists. - Do not include in numeric expense totals. - Display an explicit
unknown-amount indicator.

Dashboard calculations must use centralized services and must be tested.

------------------------------------------------------------------------

# 7. Property and rental-unit management

A property may be a standalone rental unit or a building containing
multiple units.

Recommended model:

-   `properties`: building/property-level record.
-   `units`: rentable unit within a property; a standalone property may
    have one default unit.

If the implementation chooses a simpler single `Property` model that
represents each rentable unit, document this choice and still allow
grouping units under a building. Prefer a separate `Building`/`Property`
and `Unit` model if it keeps the domain clearer.

## Property fields

-   ID.
-   Name.
-   Property type.
-   Address.
-   City.
-   Postal code.
-   Description.
-   Optional photo.
-   Notes.
-   Active/inactive status.
-   Created and updated timestamps.

Property types: - Apartment. - House. - Commercial space. - Office. -
Building. - Other.

## Unit fields

-   Parent property/building.
-   Unit name or number.
-   Floor.
-   Description.
-   Default monthly rent (optional).
-   Status: vacant, occupied, inactive.
-   Notes.

Features: - Create, view, edit, archive. - Search and filter. - Property
detail page. - List units under a building. - View current tenant and
active contract. - View rent history. - View utility meters and
readings. - View utility bills. - View general expenses. - View linked
documents. - View property-level financial summary.

Do not permanently delete a property/unit with financial history.
Archive it.

------------------------------------------------------------------------

# 8. Tenant management

Tenant fields:

-   ID.
-   Full name.
-   Phone.
-   Email (optional).
-   Optional national ID reference (only if the owner chooses to record
    it).
-   Contact address (optional).
-   Notes.
-   Created and updated timestamps.
-   Archived status.

Features: - Create, view, edit, archive. - Search by name or phone. -
Tenant detail page. - Current and past rental contracts. - Rent charges
and payments. - Outstanding balances. - Linked documents.

Privacy: - Do not collect unnecessary sensitive information. - Never
expose tenant information publicly. - Do not permanently delete tenants
who have contracts or financial records.

A tenant is linked to a unit through a rental contract, not permanently
to the property.

------------------------------------------------------------------------

# 9. Rental contracts

A rental contract connects a tenant to a rentable unit.

Fields:

-   Unit.
-   Tenant.
-   Start date.
-   End date (optional).
-   Monthly rent in centimes.
-   Security deposit (optional).
-   Rent due day (1--28 recommended to avoid month-end ambiguity).
-   Payment frequency (monthly for MVP).
-   Contract status: draft, active, completed, terminated.
-   Notes.
-   Contract document attachment.
-   Created and updated timestamps.

Rules: - A unit should not have overlapping active contracts unless the
owner explicitly confirms an exceptional arrangement. - Historical
contracts remain available. - Rent changes must not rewrite old rent
charges. - A new rent amount takes effect from a specified date. -
Support early termination with a recorded date and reason. - A tenant
may have multiple historical contracts.

------------------------------------------------------------------------

# 10. Rent obligations and payments

Separate rent charges from rent payments.

## Rent charge

Represents the amount due for a specific contract and billing period.

Fields: - Contract. - Unit/property. - Tenant. - Billing month. - Due
date. - Expected amount in centimes. - Optional notes. - Status derived
from payments and due date. - Created timestamp.

Generate monthly rent charges for active contracts. Provide: - Generate
for one contract. - Generate for all active contracts. - Generate for a
selected month. - Preview before generation. - Duplicate prevention. -
Clear report of skipped contracts and reasons.

Never generate duplicate charges for the same contract and billing
period.

Historical rent amount must be snapshotted on the charge. Do not
recalculate old charges from the contract's current rent.

## Rent payment

Fields: - Rent charge. - Payment date. - Amount in centimes. - Payment
method. - Reference. - Notes. - Optional receipt document. - Valid/void
status. - Created timestamp.

Payment methods: - Cash. - Bank transfer. - Cheque. - Other.

Support: - Full payments. - Partial payments. - Multiple payments for
one charge. - Advance payments, if implemented, through an explicit
allocation model. Do not silently allocate an advance to arbitrary
months. - Corrections and voiding with audit trail. - Payment history.

Calculations: - `paid_amount = sum(valid payment allocations)` -
`remaining_balance = expected_amount - paid_amount`

Statuses: - Paid when remaining balance is zero. - Partially paid when
paid amount is positive and balance remains. - Unpaid when no valid
payment has been allocated. - Overdue when due date has passed and
balance remains.

Prevent accidental overpayment. If overpayment is allowed, require
explicit confirmation and record the excess as unapplied credit or an
advance, not as a negative outstanding balance.

Do not allow deletion of a payment without an audit trail. Prefer
void/reversal.

------------------------------------------------------------------------

# 11. Electricity meters and readings

Allow one or more electricity meters per unit/property. A single meter
may also be shared by several units of the same property.

## Meter fields

-   Unit(s)/property: one or more units, or the whole property.
-   Utility type = electricity.
-   Meter identifier.
-   Description/location.
-   Installation date.
-   Active/inactive status.
-   Notes.

## Reading fields

-   Meter.
-   Reading date.
-   Reading value.
-   Unit: kWh.
-   Optional reading photo.
-   Notes.
-   Created timestamp.

For a new reading, derive the previous reading from the immediately
preceding valid reading for the same meter. Show it to the user before
saving.

Consumption: `current_reading - previous_reading`

Validation: - Reading value cannot be lower than the previous valid
reading. - Reading dates must be chronological. - Prevent duplicate
readings for the same meter and timestamp/date according to the chosen
rule. - Do not silently overwrite old readings. - Corrections must
preserve an audit trail. - A first reading may have no previous reading;
do not invent consumption.

Screens: - Meter list. - Meter detail. - Add reading. - Reading
history. - Consumption chart by month. - Reading photo preview.

Do not infer a monetary cost from consumption unless a configurable
tariff feature is deliberately added later. The invoice amount is
authoritative for billed costs.

------------------------------------------------------------------------

# 12. Water meters and readings

Implement the same robust structure as electricity, with utility type =
water and unit = cubic meters (`m³`).

Support: - Multiple meters per unit/property. - A meter shared by
several units of the same property. - Meter identifiers. -
Historical readings. - Automatic previous reading. - Consumption
calculation. - Chronology validation. - Correction audit trail. -
Reading photos. - Monthly consumption charts.

A reading can exist without a bill. A bill can exist without a reading.

------------------------------------------------------------------------

# 13. Utility invoices and utility payments

A utility invoice is not the same thing as a meter reading or a payment.

## Utility bill fields

-   Unit/property.
-   Utility type: electricity or water.
-   Optional meter.
-   Invoice number.
-   Billing period start.
-   Billing period end.
-   Issue date.
-   Due date.
-   Consumption (optional).
-   Amount in centimes (required for a quantified invoice; unknown
    amount can be supported only if the real invoice is not yet
    available).
-   Tax/fees/adjustments (optional informational fields).
-   Invoice document.
-   Notes.
-   Status derived from payments.

## Utility payments

-   Utility bill.
-   Payment date.
-   Amount in centimes.
-   Payment method.
-   Reference.
-   Receipt document.
-   Notes.
-   Valid/void status.

Rules: - Support full and partial payments. - Calculate outstanding
balance from valid payments. - Keep invoice, reading, and payment
separate. - Never assume a fixed unit price. - Allow bills without meter
readings. - Allow readings without bills. - Avoid double-counting
invoice amounts and their payment records in cash-flow reports. - Use
explicit bill status: unpaid, partially paid, paid, overdue. - Preserve
corrections with audit logs.

If an invoice amount is unknown, represent it as unknown/null, not zero.
Do not include it in numeric totals.

------------------------------------------------------------------------

# 14. Dynamic expense categories

Expense categories must be user-managed and unlimited. Do not hardcode
the category list in application logic.

Create an `expense_categories` table.

Fields: - ID. - Name. - Optional description. - Optional icon
identifier. - Optional color. - Active/archived status. - Created and
updated timestamps.

Features: - Create unlimited categories. - Edit name, description, icon,
and color. - Archive and restore categories. - Create a category
directly from the Add Expense form. - Reuse categories across all
properties. - Filter reports by category. - Show all categories
dynamically in reports and charts. - Prevent accidental duplicate
category names, using case-insensitive normalization where supported. -
Do not delete categories referenced by historical expenses. - Renaming a
category should update its display name while preserving expense
relationships.

Seed suggested categories, but allow all categories to be customized.

Suggested initial categories: - Maintenance. - Repairs. - Plumbing. -
Electrical repairs. - Painting. - Cleaning. - Building management
fees. - Insurance. - Taxes. - Security. - Gardening. - Internet. -
Other.

These are defaults only, not a fixed list.

------------------------------------------------------------------------

# 15. General expenses --- including unknown amounts and Paid checkbox

Create a general expense module for any property-related cost that is
not better represented as rent or a utility invoice.

Examples: - Repairs. - Maintenance. - Painting. - Cleaning. -
Insurance. - Taxes. - Building fees. - Gardening. - Security. -
Internet. - Other custom expenses.

## Expense fields

-   ID.
-   Property/unit (optional if portfolio-wide).
-   Dynamic category (optional).
-   Description.
-   Amount in centimes (nullable).
-   Amount-known flag if needed; ensure null is the canonical
    representation for unknown amount.
-   Expense date.
-   Payment status.
-   Payment date (optional).
-   Payment method (optional).
-   Payment reference (optional).
-   Notes.
-   Optional receipt/document.
-   Created and updated timestamps.
-   Archived/void status as appropriate.

## Critical requirement: amount and payment status are independent

The expense form must include a clear Paid checkbox.

The owner must be able to: - Add an expense with a known amount and mark
it paid. - Add an expense with a known amount and leave it unpaid. - Add
an expense with an unknown amount and mark it paid. - Add an expense
with an unknown amount and leave it unpaid. - Enter the amount later
without changing the payment status automatically. - Change the payment
status explicitly. - Record a payment date even if the amount is
unknown.

Do not: - Force an unknown amount to zero. - Automatically mark an
expense paid when an amount is entered. - Automatically mark an expense
unpaid when its amount is missing. - Assume a receipt upload proves
payment. - Include unknown amounts in monetary totals.

Display: - Paid badge. - Unpaid badge. - Amount unknown label when
amount is null. - Payment date when available. - Category and property.

## Payment model decision

For simple one-time general expenses, a Paid/Unpaid checkbox may be
sufficient for the MVP, but retain payment metadata and an audit trail.

If partial payments are needed for general expenses, implement a
separate `expense_payments` table and derive the paid balance/status
from payment records. Do not combine a manual checkbox and payment
ledger in a way that produces contradictory totals.

For MVP, choose one coherent approach: - Recommended: `Expense` can have
nullable amount and a manual payment status for unknown-amount cases;
when an amount is known and partial payment tracking is needed, use
linked payment records. Document the exact semantics. - Ensure the owner
can still mark an unknown-amount expense as paid.

Unknown-amount expenses: - Count in expense records and paid/unpaid
counts. - Do not contribute to monetary totals, averages, or cash-flow
amounts. - Appear in reports under a separate "amount unknown"
count/list. - Can be updated with an amount later.

------------------------------------------------------------------------

# 16. Expense records and accounting boundaries

Do not duplicate costs.

Use separate records for: - Rent obligations. - Rent payments. - Utility
invoices. - Utility payments. - General expenses. - General expense
payments if used.

Reporting must clearly distinguish:

**Cash basis:** money actually received or paid during the selected
period.

**Obligation/invoice basis:** amounts charged or invoiced during the
selected period, regardless of whether paid.

Do not count a utility invoice as an expense again when its payment is
recorded. For cash flow, count the payment. For invoice reports, count
the bill. Label report basis clearly.

Do not count unknown monetary values as zero in averages or totals.
Exclude them from numeric calculations and show their count separately.

------------------------------------------------------------------------

# 17. Documents, receipts, and file security

Create a document center.

Supported formats: - PDF. - JPG/JPEG. - PNG. - WEBP.

Categories: - Rental contracts. - Rent receipts. - Electricity
invoices. - Water invoices. - Utility payment receipts. - General
expense receipts. - Meter reading photos. - Property photos. - Other.

Document metadata: - Original filename. - Generated storage filename. -
MIME type. - File size. - Storage disk/path. - Category. - Upload
timestamp. - Optional property/unit. - Optional tenant. - Optional
contract. - Optional payment. - Optional bill. - Optional expense. -
Description.

Features: - Upload. - Preview images and PDFs. - Download. - Search. -
Filter by property and category. - Link to relevant financial records. -
Delete with confirmation and audit trail.

Security: - Store private documents on a private Laravel filesystem
disk, not in a public directory. - Serve through authenticated,
authorized controller routes. - Validate extension, MIME type, file
size, and actual file content where feasible. - Generate safe random
storage names. - Never trust user-supplied paths or filenames. - Prevent
path traversal. - Apply a reasonable configurable upload size limit. -
Do not expose private document paths in the UI. - Ensure document
cleanup does not delete files still referenced by other records. - Back
up uploaded files together with the database.

------------------------------------------------------------------------

# 18. Financial reports

Build reports with filters: - Current month. - Previous month. - Current
quarter. - Current year. - Custom date range. - All properties or one
property. - Expense category. - Utility type.

## Reports

### A. Rent report

-   Expected rent charges.
-   Rent collected.
-   Outstanding rent.
-   Overdue rent.
-   Collection rate.
-   Per-property and per-tenant breakdown.

### B. Utility report

-   Electricity invoices.
-   Water invoices.
-   Electricity payments.
-   Water payments.
-   Outstanding utility balances.
-   Electricity consumption.
-   Water consumption.

### C. General expenses report

-   Expense totals by category for known amounts.
-   Paid versus unpaid counts.
-   Unknown-amount expense count.
-   Per-property breakdown.
-   Date breakdown.

### D. Property performance

-   Rent charged.
-   Rent collected.
-   Utility payments.
-   General expenses paid.
-   Net cash flow.
-   Outstanding rent and utility balances.
-   Unknown-amount expense count.

### E. Annual report

-   Month-by-month rent collected.
-   Month-by-month rent expected.
-   Electricity payments.
-   Water payments.
-   General expenses paid.
-   Net cash flow.
-   Outstanding balances at period end.

## Calculation rules

Centralize report calculations in services/queries. Avoid N+1 queries.

Use explicit report basis: - Cash basis for actual receipts and
payments. - Charge/invoice basis for obligations and invoices.

Net cash flow for a period:
`valid rent receipts - valid utility payments - valid general expense payments`

If general expenses use a manual paid checkbox with a known amount,
include the amount only when payment date is known and falls in the
selected period. If amount is unknown, never include a numeric value.

Do not subtract an unpaid invoice from cash flow. Show unpaid
liabilities separately.

Collection rate: `rent collected / rent expected * 100`, with zero-safe
handling.

Charts must use real filtered database data.

------------------------------------------------------------------------

# 19. Exports

Implement actual export files.

## Excel

-   Properties and units.
-   Tenants.
-   Rental contracts.
-   Rent charges.
-   Rent payments.
-   Electricity meters and readings.
-   Water meters and readings.
-   Utility bills.
-   Utility payments.
-   Expense categories.
-   General expenses.
-   Financial summaries.

## CSV

-   Rent payments.
-   Utility invoices/payments.
-   Meter readings.
-   General expenses.

## PDF

-   Monthly portfolio summary.
-   Annual portfolio summary.
-   Individual property report.
-   Tenant rent statement.
-   Rent receipt.
-   Utility bill/payment summary.
-   General expenses report.

Export options: - Date range. - Property/unit. - Category. - Report
basis where relevant. - All properties.

Requirements: - Format amounts in MAD. - Include report filters and
generation date. - Clearly label unknown amounts. - Never export null
unknown amounts as zero. - Use readable tables and page
headers/footers. - Escape user-entered text safely. - Ensure exports are
generated server-side and authorized.

------------------------------------------------------------------------

# 20. Backup and restore

Provide complete application backup and restore.

Backup must include: - SQLite database. - Private uploaded documents. -
Required application metadata/settings. - A manifest with backup version
and creation time.

Create a ZIP archive.

Restore: - Require explicit confirmation. - Validate archive structure
and manifest. - Reject unsafe paths and path traversal entries. -
Validate file sizes and types. - Create a safety backup before replacing
live data. - Preserve document relationships. - Restore atomically where
possible. - Provide clear success/failure feedback. - Never silently
overwrite data.

Document local backup storage and recommend copying backups to a
separate drive. Do not claim a backup is complete until both database
and document files are included.

------------------------------------------------------------------------

# 21. Settings

Settings screen: - Currency code and symbol (default MAD / DH). - Locale
(default French). - Timezone (default Africa/Casablanca). - Date
format. - Theme. - Default dashboard period. - Default rent due day. -
Upload size limit. - Backup location/status. - Application information.

For MVP, currency can default to MAD. If multi-currency is not
implemented, keep all records in MAD and do not present currency
conversion.

------------------------------------------------------------------------

# 22. Database model proposal

Design normalized Eloquent models and migrations. Names can be adapted
if the architecture is clearer, but preserve the relationships and
business rules.

Suggested models/tables:

1.  `users`
2.  `properties` or `buildings`
3.  `units`
4.  `tenants`
5.  `rental_contracts`
6.  `rent_charges`
7.  `rent_payments`
8.  `rent_payment_allocations` if advance payments or split allocations
    are implemented
9.  `utility_meters`
10. `meter_readings`
11. `utility_bills`
12. `utility_payments`
13. `expense_categories`
14. `expenses`
15. `expense_payments` if partial general-expense payments are
    implemented
16. `documents`
17. `audit_logs`
18. `app_settings`

Use: - Foreign keys. - Indexes for common filters. - Unique constraints
for duplicate prevention. - Nullable amounts where unknown values are
allowed. - Integer centimes for money. - Soft deletes/archival only
where appropriate. - Explicit status columns or derived status logic;
avoid contradictory duplicated state.

Suggested relationship examples:

-   Property has many Units.
-   Unit has many RentalContracts.
-   Tenant has many RentalContracts.
-   RentalContract has many RentCharges.
-   RentCharge has many RentPayments or allocations.
-   Unit has many UtilityMeters.
-   UtilityMeter has many MeterReadings.
-   Unit has many UtilityBills.
-   UtilityBill has many UtilityPayments.
-   ExpenseCategory has many Expenses.
-   Property/Unit has many Expenses.
-   Document belongs to relevant entities through explicit nullable
    foreign keys or a carefully designed polymorphic relation. Prefer a
    design that maintains referential integrity and is easy to query.
-   AuditLog records sensitive actions and actor.

Do not create a giant polymorphic financial transaction table that makes
accounting unclear.

------------------------------------------------------------------------

# 23. Critical business rules and edge cases

Implement and test all of the following:

1.  Historical rent charges keep the rent amount that applied when
    generated.
2.  Changing contract rent does not alter old charges.
3.  A charge cannot be generated twice for the same contract and month.
4.  Partial rent payments calculate the remaining balance correctly.
5.  Voided payments do not count toward balances.
6.  Overdue status depends on due date and remaining balance.
7.  A payment must not silently create a negative balance.
8.  Meter consumption cannot be negative.
9.  First meter reading does not invent previous consumption.
10. Meter readings are chronological.
11. Utility bills and utility payments are separate.
12. Utility bills are not double-counted in cash flow when paid.
13. Expense categories are dynamic and reusable across properties.
14. Archiving a category does not remove old expenses.
15. An expense may be Paid while its amount is unknown.
16. Unknown expense amount is null, not zero.
17. Unknown amounts do not contribute to totals or averages.
18. Entering an amount later does not silently change payment status.
19. Unknown-amount expense records still appear in counts and lists.
20. Historical tenant and property records remain available.
21. Document upload does not imply payment.
22. Deleting/archiving entities must not orphan financial history.
23. Report date filters use clearly defined date fields (payment date
    versus invoice/charge date).
24. Cash-basis and obligation-basis figures are labeled separately.
25. Backup includes database and documents.
26. Restore rejects malicious archive paths.
27. All financial writes use database transactions when multiple records
    are affected.
28. User-visible errors are understandable and do not leak stack traces
    or secrets.

------------------------------------------------------------------------

# 24. Development phases

Implement in the following order. Each phase must end with tests and a
working application.

## Phase 1 --- Project foundation

-   Inspect repository.
-   Set up latest compatible Laravel.
-   Configure Blade, Livewire, Tailwind, Vite.
-   Configure SQLite.
-   Configure authentication with no public registration.
-   Create application shell and responsive navigation.
-   Set up localization and MAD formatting.
-   Add Pint and tests.
-   Create README and `.env.example`.

## Phase 2 --- Database and core entities

-   Design migrations and Eloquent relationships.
-   Properties/buildings and units.
-   Tenants.
-   Rental contracts.
-   Factories and realistic development seeders.
-   CRUD screens, filters, detail pages.
-   Archival behavior.

## Phase 3 --- Rent accounting

-   Rent charge generation and preview.
-   Duplicate prevention.
-   Rent payment records.
-   Partial payment logic.
-   Balance/status services.
-   Payment history.
-   Audit trail.
-   Tests for rent calculations.

## Phase 4 --- Utilities

-   Electricity meters/readings.
-   Water meters/readings.
-   Previous reading and consumption logic.
-   Utility bills.
-   Utility payments.
-   Outstanding balance and status logic.
-   Consumption charts.
-   Tests for chronology and balances.

## Phase 5 --- General expenses

-   Dynamic expense categories.
-   Add category inline.
-   Category archive/restore.
-   General expense CRUD.
-   Nullable/unknown amount.
-   Paid checkbox independent of amount.
-   Payment date and payment metadata.
-   Optional partial expense payment ledger if implemented.
-   Tests for paid unknown amount and totals.

## Phase 6 --- Documents

-   Private file storage.
-   Secure uploads and downloads.
-   Document metadata and links.
-   PDF/image previews.
-   Receipt and contract attachment flows.
-   Upload security tests.

## Phase 7 --- Dashboard and reports

-   Portfolio KPIs.
-   Property filters.
-   Rent reports.
-   Utility reports.
-   Expense reports.
-   Cash versus obligation basis.
-   Charts.
-   Unknown-amount counts.
-   Performance/query optimization.

## Phase 8 --- Exports

-   Excel.
-   CSV.
-   PDF.
-   Date and property filters.
-   Correct MAD formatting.
-   Export tests.

## Phase 9 --- Backup and restore

-   Database and document archive.
-   Manifest.
-   Validation.
-   Safety backup before restore.
-   Restore process.
-   Tests.

## Phase 10 --- Final quality assurance

-   End-to-end workflows.
-   Security review.
-   Responsive testing.
-   Accessibility basics.
-   Performance review.
-   Empty/error/loading states.
-   README completion.
-   Verify all definition-of-done requirements.

------------------------------------------------------------------------

# 25. Required automated tests

At minimum, write tests for:

## Authentication and access

-   Guest cannot access private routes.
-   No public registration route.
-   Authenticated owner can access application.

## Properties and contracts

-   Create property and unit.
-   Create tenant.
-   Create contract.
-   Prevent overlapping active contracts.
-   Archive without losing history.

## Rent

-   Generate monthly charge.
-   Prevent duplicate generation.
-   Preserve historical rent amount after contract rent change.
-   Full payment.
-   Partial payment.
-   Multiple payments.
-   Overdue calculation.
-   Voided payment excluded.
-   Overpayment handling.

## Utilities

-   First meter reading.
-   Valid consumption.
-   Reject decreasing reading.
-   Reject duplicate reading.
-   Chronological reading enforcement.
-   Utility bill with no reading.
-   Reading with no bill.
-   Partial utility payment.
-   Utility outstanding balance.
-   Voided utility payment excluded.

## Expenses

-   Create custom category.
-   Rename and archive category.
-   Create expense with known amount and paid status.
-   Create expense with unknown amount and paid status.
-   Create expense with unknown amount and unpaid status.
-   Unknown amount excluded from totals.
-   Unknown amount included in record counts.
-   Enter amount later without changing status.
-   Category remains linked after rename.
-   Archived category does not erase history.

## Documents

-   Reject invalid file types.
-   Reject oversized uploads.
-   Authorized document download.
-   Unauthorized access denied.
-   Safe filename generation.

## Reports and exports

-   Cash-basis totals.
-   Obligation-basis totals.
-   No double counting.
-   Date filters.
-   Property filters.
-   Unknown amounts handled correctly.
-   Export contents and formatting.

## Backup

-   Backup includes database and documents.
-   Restore validates manifest.
-   Restore rejects path traversal.
-   Restore failure does not corrupt existing data.

------------------------------------------------------------------------

# 26. Definition of done

The system is complete only when the owner can:

1.  Log in securely.
2.  Create multiple properties/buildings and rental units.
3.  Add and archive tenants.
4.  Create and manage rental contracts.
5.  Generate monthly rent charges.
6.  Record full and partial rent payments.
7.  View paid, partially paid, unpaid, and overdue rent.
8.  Change rent for future periods without rewriting history.
9.  Register multiple electricity meters.
10. Register multiple water meters.
11. Enter readings and calculate consumption.
12. View reading history and charts.
13. Record electricity and water invoices.
14. Record full and partial utility payments.
15. Create unlimited custom expense categories.
16. Add expenses under any category.
17. Mark an expense paid even when its amount is unknown.
18. Record payment dates and references.
19. Enter unknown amounts later without losing payment status.
20. Upload, preview, and download receipts and contracts securely.
21. Record maintenance and other expenses.
22. View portfolio and per-property financial dashboards.
23. View monthly and yearly reports.
24. Distinguish cash flow from billed/obligation figures.
25. Export Excel, CSV, and PDF reports.
26. Back up database and documents.
27. Restore a validated backup safely.
28. Restart the application without losing data.

------------------------------------------------------------------------

# 27. Required final deliverables

Provide:

-   Complete Laravel source code.
-   Composer and frontend dependency manifests.
-   Database migrations.
-   Eloquent models and relationships.
-   Seeders and factories.
-   Controllers, Livewire components, services, actions, policies, and
    requests.
-   Blade views and reusable UI components.
-   Automated tests.
-   Export implementation.
-   Secure document storage implementation.
-   Backup and restore implementation.
-   `.env.example`.
-   `README.md`.
-   Installation and startup instructions.
-   Database migration instructions.
-   Test instructions.
-   Backup/restore instructions.
-   Notes about deployment and moving from SQLite to MySQL if needed.

The README must explain how to install dependencies, configure the
environment, generate the app key, migrate the database, create the
initial owner account, build frontend assets, and run the application.

Do not include real credentials or secrets.

------------------------------------------------------------------------

# 28. First action

Start now:

1.  Inspect the project directory.
2.  Report the detected environment and existing files.
3.  Present a concise implementation plan based on this specification.
4.  Identify any compatibility issue with the chosen Laravel/PHP/package
    versions.
5.  Begin Phase 1.
6.  Do not stop after producing a plan or a visual mockup. Implement,
    run, test, and verify the foundation.

Keep this document as the authoritative requirements reference
throughout development. If a future user instruction changes a
requirement, update the implementation and relevant documentation
without losing historical data.

------------------------------------------------------------------------

# 29. Implementation decisions (Phase 1)

The following decisions were made while implementing the foundation and
are part of the project requirements from this point on.

## 29.1 Runtime and packages

-   The application uses the installed stack: Laravel 13, Livewire 4,
    Flux UI 2 (free components only), Fortify and Pest 4.
-   No dependency is added unless it is required and explicitly
    approved. In particular, the optional PHP `intl` extension is not
    required.

## 29.2 Single-owner authentication

-   Public registration is disabled. `config/fortify.php` enables only
    two-factor authentication and passkeys.
-   Email verification, password reset by email and the related routes,
    views and actions are removed. Mail uses the `log` mailer.
-   The owner account is created or updated with
    `php artisan app:create-owner`. The command accepts `--name`,
    `--email`, `--password` and `--force`, and falls back to `OWNER_NAME`,
    `OWNER_EMAIL` and `OWNER_PASSWORD` from the environment.
-   Passwords must contain at least 12 characters, with letters and
    digits. After the first login, the owner changes the password from
    Settings → Security.
-   The first owner created by the command is marked as verified; the
    `email_verified_at` column is kept for compatibility but verification
    is no longer part of the login flow.

## 29.3 Localization, time zone and direction

-   French (`fr`) is the default interface and application locale.
-   English (`en`) is the fallback locale.
-   Arabic (`ar`) is prepared as a future right-to-left locale; layouts
    emit the matching `dir` attribute from `config/property.php`.
-   The application time zone is `Africa/Casablanca`.
-   French translations live in `lang/fr.json` and the `lang/fr/`
    directory (navigation, dashboard, validation, authentication and
    common strings). English translations are kept in `lang/en/`.

## 29.4 Money

-   All monetary values are stored as integer centimes.
-   `App\Support\Money` handles parsing, formatting and arithmetic
    without floating point values and without `NumberFormatter`.
-   Display uses the `DH` symbol, a comma decimal separator and a narrow
    no-break space as the thousands separator. Reports and exports use
    `MAD` as the currency code.
-   A `null` amount is displayed as an explicit "Montant inconnu" label
    rather than as zero.

## 29.5 Navigation and shell

-   `config/navigation.php` is the single source of truth for the five
    navigation groups and all fifteen modules required by the
    specification.
-   Modules that do not have a route yet are rendered as disabled entries
    with a "Bientôt" badge and explain that they will arrive in a later
    phase. No link points to a missing route.
-   Page titles are resolved from the current route name through the
    `titles` map in `config/navigation.php`.
-   Domain screens use class-based Livewire components in
    `app/Livewire/<Domain>/` with views in `resources/views/livewire/`.
    Starter-kit authentication and settings screens remain single-file
    Livewire components.
-   The application starts in the light theme. Dark mode remains
    available from the appearance settings; the hard-coded dark class was
    removed from the layouts.

## 29.6 Dashboard

-   Phase 1 displays an honest welcome and system-status dashboard: owner
    email, database driver, currency, time zone, language and private
    document storage.
-   Real financial indicators are deferred until the property, tenant and
    contract modules exist (Phase 7).
-   The empty state explains that indicators will appear once data is
    recorded, instead of showing invented figures.

## 29.7 Verification

-   Every phase must pass the Pest suite, Pint, PHPStan and the
    production frontend build before it is considered complete.
-   Behaviour changes receive regression tests. Registration, password
    reset and email verification routes are tested as unavailable, not
    only skipped.
-   `README.md` documents installation, owner creation, development,
    testing, deployment and the SQLite-to-MySQL migration path.

------------------------------------------------------------------------

# 30. Implementation decisions (Phase 2)

These decisions define the core entities and are part of the project
requirements from this point on.

## 30.1 Domain model

-   `properties` represent a building or a standalone property. `units`
    are the rentable units inside a property. A standalone property may
    simply have one unit.
-   Property types are `apartment`, `house`, `commercial_space`,
    `office`, `building` and `other`.
-   Unit statuses are `vacant`, `occupied` and `inactive`.
-   `tenants` are independent records linked to units through contracts,
    never directly to a property.
-   `rental_contracts` link one tenant to one unit. They snapshot the
    monthly rent in centimes, an optional deposit in centimes, the due
    day (1--28) and the payment frequency (`monthly` for now).
-   Contract statuses are `draft`, `active`, `completed` and
    `terminated`. Termination stores `terminated_at` and
    `termination_reason`; completing keeps the end date.
-   A property has a reserved `photo_path` column, but photo and document
    uploads are implemented with the document module in Phase 6.

## 30.2 Archival instead of deletion

-   Properties and tenants use an `archived_at` timestamp. Units use the
    `inactive` status. The interface never offers a hard delete.
-   Archiving a property, unit or tenant is refused while it has an
    active contract. The owner must complete or terminate the contract
    first.
-   Archived records remain reachable through the status filters and
    detail pages, and can be restored. Financial and contract history is
    never destroyed.
-   Contracts are never deleted from the interface. They are completed or
    terminated so their history stays available.

## 30.3 Contracts, overlaps and occupancy

-   Two active contracts overlap when they belong to the same unit and
    their date ranges intersect. A null end date means open-ended.
-   Draft, completed and terminated contracts never block another
    contract.
-   Saving or activating an overlapping active contract requires the
    explicit `overlap_confirmed` flag. Without it, validation fails with
    a clear message. The flag is reset when the contract is completed.
-   Activating a draft contract performs the overlap check again.
-   A unit becomes `occupied` when an active contract covers the current
    date, and `vacant` otherwise. Units can be manually set `inactive`,
    which also removes them from new contract forms.
-   Activated, completed, terminated, edited and deleted contracts
    synchronize the unit status automatically.

## 30.4 Screens and behaviour

-   Routes: `properties.index/create/show/edit`,
    `properties/{property}/units/create`, `units/{unit}/edit`,
    `tenants.index/create/show/edit` and
    `contracts.index/create/show/edit`.
-   Lists provide search, type/status filters and pagination. Archived
    records are hidden by default.
-   Detail pages show the property summary (unit counts, active monthly
    rent), the units with their current tenant, the tenant contract
    history and the contract details.
-   Amounts entered as text are parsed by `App\Support\Money`. Invalid or
    negative values are rejected instead of being stored as zero.
-   Creating a contract from a tenant or unit page pre-fills the related
    record; selecting a unit pre-fills its default rent.
-   Contract screens expose activation, completion and termination with
    a date and reason. Termination cannot predate the contract start.
-   The property summary uses the rent of active contracts covering
    today. Rent charges, payments and balances are implemented in
    Phase 3.

## 30.5 Development data

-   `DemoDataSeeder` creates a small, realistic Moroccan portfolio with
    three properties, six units, four tenants and five contracts in
    different statuses.
-   `DatabaseSeeder` calls it only in the `local` and `development`
    environments. The seeder is idempotent and never creates the owner
    account.

## 30.6 Verification

-   Tests cover property, unit, tenant and contract creation, validation,
    editing, search and filters, archival rules, overlap prevention and
    confirmation, activation, completion, termination, unit occupancy
    synchronization, the development seeder and access to every core
    screen.
-   As in Phase 1, a phase is complete only when the Pest suite, Pint,
    PHPStan and the production frontend build all pass.

------------------------------------------------------------------------

# 31. Implementation decisions (Phase 3)

These decisions define rent accounting and are part of the project
requirements from this point on.

## 31.1 Rent charges

-   `rent_charges` stores one row per contract and billing month, with a
    unique index on `(rental_contract_id, billing_month)`. `billing_month`
    is always the first day of the month.
-   The due date is the billing month start plus `due_day - 1`; the due
    day is clamped to 1--28.
-   A charge snapshots `expected_amount_centimes` from the contract at
    generation time. Later rent revisions never recalculate existing
    charges.
-   Only contracts in the `active` status that cover the billing month
    are generated. Draft, completed and terminated contracts are skipped
    with an explicit reason. There is no proration for partial months.
-   Generation is idempotent. `RentChargeGenerator::preview()` reports
    what would be created and why a contract is skipped
    (`already_generated`, `not_active`, `not_covering`); `generate()`
    creates the missing charges inside a transaction and records an audit
    entry for every created charge.

## 31.2 Rent payments

-   `rent_payments` belongs to exactly one charge. Payment methods are
    `cash`, `bank_transfer`, `cheque` and `other`.
-   Payments are `valid` or `void`. Voiding keeps the row, stores
    `voided_at` and `void_reason`, and excludes it from every balance.
    Payments are never deleted.
-   Full, partial and multiple payments per charge are supported.
    Overpayment is refused; advances and unapplied credit are out of
    scope until an explicit allocation model exists.
-   `paid_amount` is the sum of valid payments. `remaining_balance` is
    `max(0, expected_amount - paid_amount)`.
-   The derived status is: `paid` when the balance is zero, otherwise
    `overdue` when the due date has passed, otherwise `partially_paid`
    when a valid payment exists, otherwise `unpaid`.

## 31.3 Audit trail

-   `audit_logs` stores the actor, action, morph target and JSON metadata.
    Actions recorded in Phase 3 are `rent_charge.generated`,
    `rent_payment.recorded` and `rent_payment.voided`. The acting owner
    is nullable so history survives an account removal.
-   The charge detail page displays the audit trail for the charge and its
    payments.

## 31.4 Screens and routes

-   Routes: `rent.index`, `rent.generate` and `rent.show`
    (`rent/{charge}`). `rent/generate` is registered before the detail
    route.
-   The rent list is searchable by tenant, phone, unit or property and
    filterable by status, month and contract. Amounts default to the
    contract filter when opened from a contract page.
-   The generation screen previews candidates before saving and reports
    created and skipped rows with reasons.
-   The charge detail screen shows the amounts, payment form, payment
    history and audit trail, and lets the owner void a payment with a
    mandatory reason.

## 31.5 Development data

-   `DemoDataSeeder` also generates the last three months of charges for
    the active contracts and records a mix of full, partial and unpaid
    situations. It remains idempotent and is still limited to the local
    and development environments.

## 31.6 Verification

-   Tests cover generation and preview, duplicate prevention, rent
    snapshotting, contract eligibility, property and contract filters,
    full and partial payments, overpayment and invalid-amount rejection,
    derived statuses, voiding and its exclusion from balances, the audit
    trail, access to every rent screen and the extended demo seeder.
-   As in earlier phases, a phase is complete only when the Pest suite,
    Pint, PHPStan and the production frontend build all pass.

# 32. Implementation decisions (Phase 4)

These decisions define utility tracking and are part of the project
requirements from this point on.

## 32.1 Meters

-   `utility_meters` belongs to a property and/or a unit; both foreign
    keys are nullable so a meter can represent a shared building meter or a
    unit meter. The creation and edition screens require at least one
    location, and a unit select always derives the property from the unit.
-   `utility_type` is `electricity` or `water`. Meters are listed per
    module: `/electricity` only shows electricity meters and `/water` only
    water meters; the same components and views are reused with the type
    resolved from the route.
-   A meter stores an identifier, an optional description, installation
    date, notes and an `active` or `inactive` status. Deactivating a meter
    keeps its history and prevents no data loss; it does not delete
    readings or bills.

## 32.2 Meter readings

-   Readings are stored in `meter_readings` as `decimal(14,3)`, with a
    unique index on `(utility_meter_id, reading_date)`.
-   Readings are append-only and chronological: a new reading must be
    dated after the latest reading and cannot be lower than it. Invalid
    values are rejected.
-   Consumption is derived from the immediately previous reading of the
    same meter. The first reading never invents consumption.
-   Corrections update the existing reading, but only within its
    neighbouring readings (not lower than the previous one, not higher
    than the next one), and append a `meter_reading.corrected` audit entry
    with the old and new values.
-   The meter detail screen shows the total consumption, the last twelve
    months of monthly consumption, the reading history, linked bills and
    the audit trail.

## 32.3 Utility bills

-   `utility_bills` stores one row per invoice, attached to a property
    and/or unit and optionally to a meter. The meter must match the bill
    utility type and its unit when it has one.
-   `amount_centimes` may be null when the invoice amount is not known
    yet. Fees and consumption are optional. All amounts are integer
    centimes.
-   The derived status is `paid` when the balance is zero, `overdue` when
    the due date has passed with a remaining balance, `partially_paid`
    when a valid payment exists, `unpaid` otherwise, and
    `unknown_amount` when the amount is null.
-   The bill list supports search, type, status, property and month
    filters, and displays expected and paid totals plus the count of
    unknown amounts. The month filter matches either the bill period or
    its due date.

## 32.4 Utility payments

-   `utility_payments` belongs to exactly one bill and uses the same
    payment methods as rent. Payments are `valid` or `void`, never
    deleted. Voiding requires a reason, stores `voided_at` and
    `void_reason`, and excludes the payment from the balance.
-   Full, partial and multiple payments per bill are supported.
    Overpayment is refused. A bill whose amount is unknown cannot receive
    a payment until its amount is known.
-   `paid_amount` is the sum of valid payments and `remaining_balance` is
    `max(0, amount - paid_amount)`.
-   Recording and voiding payments append `utility_payment.recorded` and
    `utility_payment.voided` audit entries.

## 32.5 Screens and routes

-   Meter routes: `electricity.index`, `electricity.meters.create`,
    `electricity.meters.show` and `electricity.meters.edit`, with the
    same names under `water.*`.
-   Bill routes: `utility-bills.index`, `utility-bills.create`,
    `utility-bills.show` and `utility-bills.edit`. The create route is
    registered before the `{bill}` route.
-   Navigation titles and the utilities translations are provided in
    French and English; enum labels are grouped under `enums.php`.
-   The meter and bill screens follow the existing Flux UI patterns, with
    summary cards, filters, payment and reading forms, status badges and
    audit trails.

## 32.6 Development data

-   `DemoDataSeeder` also creates three electricity meters, two water
    meters, four monthly readings per meter, two bills per meter and a mix
    of full, partial, unpaid and unknown-amount situations. It remains
    idempotent and is still limited to the local and development
    environments.

## 32.7 Verification

-   Tests cover meter creation and location rules, type-specific listing,
    chronological and monotonic readings, consumption derivation and the
    monthly series, reading corrections and their audit trail, bill
    creation and unknown amounts, full and partial payments, overpayment
    and invalid-amount rejection, derived statuses, voiding with a reason,
    payment audit entries, list filters, access to every utility screen
    and the extended demo seeder.
-   As in earlier phases, a phase is complete only when the Pest suite,
    Pint, PHPStan and the production frontend build all pass.

# 33. Implementation decisions (Phase 5)

## 33.1 Expense categories

-   `expense_categories` stores a name, an optional description, icon and
    colour, and an `archived_at` timestamp. Categories are never deleted;
    they are archived and can be restored.
-   Names are normalized to a lower-cased, whitespace-collapsed `name_key`
    with a unique index, so duplicate names are detected
    case-insensitively. Renaming a category keeps its relationships to
    historical expenses.
-   Categories can be created, edited, archived and restored from a
    dedicated screen, and a new category can be created inline from the
    Add Expense form.
-   The demo seeder creates the suggested starter categories, but the list
    is not hardcoded anywhere in application logic.

## 33.2 Expenses

-   `expenses` stores an optional property and unit, an optional category,
    a description, a nullable `amount_centimes`, an expense date, a
    `is_paid` flag, optional payment metadata (date, method, reference),
    notes and an `archived_at` timestamp.
-   The amount and the payment status are independent. A null amount is
    the canonical representation of an unknown amount; it is never coerced
    to zero. Entering or changing the amount never changes `is_paid`.
    Payment metadata can be recorded even when the amount is unknown.
-   The form includes an explicit Paid checkbox. Selecting it reveals the
    optional payment date, method and reference fields.
-   When a unit is selected, the property is derived from the unit.
    Portfolio-wide expenses leave both property and unit empty; property
    expenses leave the unit empty.
-   Expenses are archived and restored rather than deleted. Archived
    expenses cannot be edited until restored.

## 33.3 Totals and filters

-   Monetary totals only sum known amounts. Unknown-amount expenses are
    counted separately and never contribute to paid or unpaid totals.
-   The expense list supports search (description, category, property,
    unit, reference or notes), category, payment, amount-known/unknown,
    property, month and active/archived filters.
-   Summary cards show known paid totals, known unpaid totals, and the
    number of unknown amounts, alongside paid and unpaid record counts.

## 33.4 Screens, routes and auditing

-   Expense routes: `expenses.index`, `expenses.create`, `expenses.show`
    and `expenses.edit`; category route: `expense-categories.index`.
-   The create routes are registered before the `{expense}` route.
    Expense screens follow the existing Flux UI patterns: summary cards,
    filters, detail and audit panels, status badges and empty states.
-   Creating, updating, archiving and restoring expenses and categories
    append `expense.*` and `expense_category.*` audit entries, labelled
    through `lang/{fr,en}/expenses.php`.
-   Navigation entries for expenses and expense categories are active in
    the Finance group, with localized French and English titles.

## 33.5 Development data and verification

-   `DemoDataSeeder` creates the starter categories and six expenses that
    cover known/unknown amounts and paid/unpaid combinations, without
    duplicating data when run twice.
-   Tests cover category creation, case-insensitive duplicate protection,
    renaming and archiving without losing expenses, inline category
    creation, known and unknown amounts, independence of the paid flag and
    amount, deriving the property from a unit, unknown-amount exclusion
    from totals, filters, archival, audit entries, access to every expense
    screen and the extended demo seeder.
-   As in earlier phases, a phase is complete only when the Pest suite,
    Pint, PHPStan and the production frontend build all pass.

# 34. Implementation decisions (Phase 6)

## 34.1 Document metadata and storage

-   `documents` stores the category, original filename, generated storage
    filename, MIME type, size in bytes, disk, path, optional description and
    upload timestamp, plus explicit nullable foreign keys for a property,
    unit, tenant, rental contract, rent charge, rent payment, utility bill,
    utility payment, expense and meter reading.
-   Files are stored on the private disk configured by
    `property.documents.disk` (`local` by default) under
    `property.documents.path`. Storage names are random UUIDs with a
    validated extension; user-supplied names never become paths.
-   The upload limit is configured with `property.documents.max_kilobytes`
    (`PROPERTY_UPLOAD_MAX_KB`, 10 MB by default). Allowed formats are PDF,
    JPG/JPEG, PNG and WEBP, validated by extension, server-guessed MIME type
    and size in the storage service.
-   Editing a document can replace its file. The previous file is deleted
    only after the new record is saved and only when no other document row
    references the same disk and path. Deleting a document removes its row
    first and then its file, so a failed file deletion leaves an orphan file
    rather than a broken record.

## 34.2 Secure access and previews

-   Files are served by authenticated controller routes `documents.download`
    and `documents.preview`. Neither route accepts a path from the request;
    the path is always read from the document record.
-   Paths are checked before touching the filesystem: absolute paths and any
    segment containing `..` are rejected with a 404, and only paths inside the
    configured document directory are served. Missing or unreadable files
    also return 404.
-   Downloads use an attachment disposition and the original filename.
    Previews use an inline disposition and are limited to images and PDFs.
    Responses set `X-Content-Type-Options: nosniff`, `no-store` caching and a
    `no-referrer` policy.
-   The interface never renders storage paths or generated filenames; it only
    exposes document IDs through the download and preview routes.

## 34.3 Screens, links and auditing

-   Document routes: `documents.index`, `documents.create`,
    `documents.show`, `documents.edit`, `documents.download` and
    `documents.preview`. The create route is registered before the
    `{document}` route.
-   The upload and edit form supports a category, description, property and
    unit, plus one optional link chosen through a type selector. Linking a
    contract, charge, payment, bill, expense or reading derives the property
    and unit when they are available.
-   Attachment panels with an upload shortcut and the attached document list
    are shown on property, contract, rent charge, utility bill and expense
    pages. The upload form can be prefilled from query parameters.
-   The document list supports search (filename, description, property or
    tenant) and filters by category and property, with total count and storage
    usage summaries.
-   Creating, updating and deleting documents append `document.created`,
    `document.updated` and `document.deleted` audit entries, labelled through
    `lang/{fr,en}/documents.php`. Deletion requires confirmation in the UI.

## 34.4 Verification

-   Tests cover metadata persistence, safe generated filenames, record links
    and location derivation, query-parameter prefill, invalid types,
    oversized uploads, authenticated download and preview responses, guest
    denial, traversal rejection, deletion of records and files, file
    replacement, search and category filters, invalid links, and attachment
    panels on related pages.
-   Documents are not seeded by the demo seeder because they require real
    files; the document center starts empty in a fresh demo database.
-   As in earlier phases, a phase is complete only when the Pest suite,
    Pint, PHPStan and the production frontend build all pass.

# 35. Implementation decisions (Phase 7)

## 35.1 Shared periods and calculation service

-   `App\Services\Reports\ReportPeriod` resolves the current month,
    previous month, current quarter, current year and custom inclusive
    date ranges. Invalid or reversed custom ranges fall back to the
    current month.
-   `App\Services\Reports\ReportService` centralizes every dashboard and
    report figure. Controller and Livewire components never calculate
    financial totals themselves.
-   Cash figures use validated payment dates. Obligation figures use
    charge billing months. Utility invoice figures use the bill issue date,
    falling back to the due date when the issue date is missing.
-   Unknown-amount expenses are always excluded from monetary totals and
    reported through an explicit count. Historical documents, archived
    properties and archived categories remain available to reports.

## 35.2 Dashboard

-   Dashboard filters are a period preset and a property. The selected
    period is displayed with the exact resolved date range.
-   KPI cards show active properties, occupied units, vacant units, active
    contracts, expected rent, collected rent, outstanding rent, paid
    electricity, paid water, paid known expenses, net cash flow,
    collection rate and the unknown-expense count.
-   Cash and obligation cards are grouped and labelled separately.
    Net cash flow is collected rent minus validated utility payments minus
    known expenses whose payment date falls in the period.
-   Charts cover the last six months and use the same property filter:
    expected versus collected rent, and monthly net cash flow.
-   Activity lists show recent rent and utility payments, recent expenses,
    recent documents, overdue rent, unpaid utility bills and upcoming due
    dates, with links to the relevant modules.

## 35.3 Reports

-   The reports screen exposes five sections through one route:
    `reports.index` with `rent`, `utility`, `expenses`, `performance` and
    `annual` sections. Filters are the period preset, optional custom
    dates, property, expense category and utility type, depending on the
    section.
-   The rent report shows expected rent, collected rent, outstanding
    balance at period end, overdue rent, collection rate and per-property
    and per-tenant breakdowns.
-   The utility report separates invoice-basis amounts, cash payments,
    outstanding balances and consumption for electricity and water, with
    invoice and unknown-amount counts and per-type tables.
-   The expense report shows known, paid and unpaid totals, paid/unpaid
    record counts, unknown-amount count, and breakdowns by category,
    property and month. Unknown amounts never contribute to a total.
-   The property performance report reconciles rent charged, rent
    collected, utility payments, paid expenses, net cash flow, outstanding
    rent, outstanding utility balances and unknown-expense counts per
    property, with totals.
-   The annual report uses the year of the selected period start and shows
    twelve monthly rows for expected rent, collected rent, electricity
    payments, water payments, paid expenses and net cash flow, plus
    year-end outstanding balances and an annual total row.
-   Consumption is derived from consecutive meter readings, attributing a
    consumption to the later reading month and never inventing consumption
    for a meter's first reading.

## 35.4 Charts and verification

-   Charts are dependency-free Blade components rendered from the
    filtered service data: single-series bars and grouped bars with money,
    quantity, percentage and number formatting.
-   Tests cover period presets and invalid ranges, rent totals and
    breakdowns, utility invoices/payments/balances/consumption, expense
    unknown-amount exclusion, dashboard KPIs and net cash flow, property
    performance, the twelve-month annual report, every report section,
    property/category filters, dashboard rendering and access control.
-   As in earlier phases, a phase is complete only when the Pest suite,
    Pint, PHPStan and the production frontend build all pass.

# 36. Implementation decisions (Phase 8)

## 36.1 Export formats and dependencies

-   Exports are generated server-side by `App\Http\Controllers\ExportsController`
    after authentication; the download endpoint always returns an attachment and
    never exposes a filesystem path.
-   No new package was added. Excel workbooks are real `.xlsx` files written
    with PHP's `ZipArchive` and a minimal OOXML workbook (inline strings, bold
    frozen header row, automatic column widths). CSV files are produced with
    native streams and a UTF-8 BOM. PDF files use a small dependency-free
    document writer with the built-in Helvetica and Courier fonts and WinAnsi
    encoding for French text.
-   Amounts are formatted in MAD with `App\Support\Money`. Unknown amounts use
    the explicit translated label in every format and are never written as zero.
    `Quantity` formats meter values and consumption.

## 36.2 Data exports

-   Excel and CSV support properties/units, tenants, contracts, rent charges,
    rent payments, utility meters, meter readings, utility bills, utility
    payments, expense categories, expenses and a monthly financial summary.
-   Filters are date range, property, expense category and utility type, applied
    to the relevant date column (billing month, payment date, reading date,
    issue date or expense date). Empty dates mean no date restriction for data
    exports.
-   The financial summary uses the shared report service and therefore follows
    the cash/obligation semantics of Phase 7.

## 36.3 PDF reports

-   Supported reports: monthly portfolio summary, annual portfolio summary,
    property performance, tenant rent statement, rent receipt, utility summary
    and general expenses report.
-   PDF reports use the current month when no dates are provided, or an
    inclusive custom range. The tenant statement requires a tenant, and the rent
    receipt requires a rent payment; missing required parameters are reported as
    validation errors.
-   Every PDF includes the report title, period, generated date and page numbers.
    Tables repeat their header row after page breaks, and long values are
    truncated safely.

## 36.4 Screens and verification

-   The exports screen is a normal authenticated controller page at
    `exports.index` with two forms (data exports and PDF reports). The
    `exports.download` route validates format, dataset/report, dates and optional
    property, category, utility type, tenant and payment filters.
-   The navigation exports entry is enabled with a localized page title.
-   Tests cover XLSX archive structure and sheet contents, CSV BOM and quoting,
    date/property filtering, unknown-amount labels, financial summary output,
    every PDF report, authenticated downloads for all three formats, invalid
    datasets and missing report parameters, guest denial and screen access.
-   As in earlier phases, a phase is complete only when the Pest suite,
    Pint, PHPStan and the production frontend build all pass.

# 37. Implementation decisions (Phase 9)

## 37.1 Backup archive

-   `App\Services\Backup\BackupService` creates a ZIP containing
    `manifest.json`, `database/database.sqlite` and every private document
    under `documents/`.
-   The SQLite snapshot is created with `VACUUM INTO`, which works for both
    file-based and in-memory connections and produces a consistent copy.
    Backups are refused for non-SQLite connections with a clear message.
-   The manifest stores the backup version (`property.backups.version`, 1),
    creation time, application name and timezone, the database path, size and
    SHA-256, and every document path, size and SHA-256. Hidden files and
    symlinks are never included.
-   Archives are stored on the private backup disk under
    `property.backups.path` (`backups` by default), with collision-safe
    generated names. Generated names follow
    `landa-backup-YYYYmmdd-HHmmss.zip`.

## 37.2 Restore validation

-   Restore requires explicit confirmation. It validates the ZIP structure,
    manifest version and required fields before touching live data.
-   Archive entries are rejected when they are absolute, contain `..` or null
    bytes, use backslashes to escape, are duplicated, or are outside
    `manifest.json`, `database/` and `documents/`. Extraction writes streams
    to explicitly resolved paths and never follows archive symlinks.
-   Manifest and actual entry sizes must match, the total uncompressed size is
    capped by `property.backups.max_restore_bytes`, and every database and
    document entry is verified against its SHA-256.
-   Restored documents are limited to the configured document extensions and
    MIME types. The restored SQLite file must pass `PRAGMA integrity_check`
    and contain the `users` and `migrations` tables.

## 37.3 Restore process

-   A safety backup is always created before replacing live data. The safety
    archive is retained even after a successful restore; temporary database
    and document copies used for rollback are removed.
-   The live database file is replaced after closing the active connection, and
    WAL/SHM sidecar files are removed first. The previous database and
    documents directory are kept aside until the new data is in place. Any
    failure copies the database back and restores the previous documents
    directory, so a failed restore does not silently corrupt existing data.
-   Restore is only possible with a file-based SQLite database. In-memory test
    databases are intentionally not restorable.
-   Document relationships are preserved because the database snapshot and the
    document files are restored together from the same archive.

## 37.4 Screens, storage and verification

-   The backups screen at `backups.index` lists archives with creation time and
    size, and supports create, download, restore and delete. External ZIP files
    can be uploaded for restore. Downloads use the authenticated
    `backups.download` route and never expose private paths.
-   The interface documents the local backup folder and warns that backups must
    be copied to a separate drive or off-site storage.
-   Tests cover archive contents and manifest, checksums, safety backups,
    database and document replacement, confirmation requirements, traversal
    rejection, checksum tampering, missing manifests, external uploads,
    listing, deletion, authenticated downloads, guest denial and filename
    traversal.
-   As in earlier phases, a phase is complete only when the Pest suite,
    Pint, PHPStan and the production frontend build all pass.

# 38. Implementation decisions (Phase 10)

## 38.1 Automated quality gate

-   The full Pest suite, Laravel Pint, PHPStan and the production Vite build
    all pass on the final revision.
-   Static analysis reports zero errors at level 7, and the codebase keeps the
    existing conventions.

## 38.2 Browser end-to-end verification

-   A temporary owner account and demo portfolio were used to exercise the
    application in Chrome through the DevTools protocol against a compiled
    asset build.
-   Verified flows: login, dashboard KPIs and charts, properties and units,
    tenants, contracts and contract documents, rent charge and partial payment
    recording, electricity and water meters, utility bills, expenses and
    categories, documents, reports, exports and backups.
-   Exports were fetched in the browser and returned valid CSV, XLSX and PDF
    payloads. A backup was created and downloaded as a ZIP from the backups
    screen.

## 38.3 Lighthouse, responsive and console review

-   The dashboard scores 100 for Accessibility, Best Practices, SEO and
    Agentic Browsing with compiled assets. The only ever-flagged item during
    QA was the local plain-HTTP origin, which is expected in development and
    covered by the documentation's HTTPS deployment guidance.
-   Accessibility fixes made during this phase: higher-contrast sidebar group
    headings, darker net cash-flow colours, higher-contrast amber badges, a
    `<main>` landmark with a keyboard skip link, and a meta description.
-   A 390 px-wide viewport shows no horizontal overflow and keeps the sidebar
    and cards usable.
-   No console errors were observed across the 22 checked pages. A cold
    dashboard load measured LCP 686 ms, TTFB 551 ms and CLS 0 on the local
    development server.

## 38.4 Security and documentation review

-   Confirmed that public registration, email verification and email password
    reset routes do not exist; every private route is behind authentication;
    file downloads, exports and backups are authorized and path-safe.
-   Confirmed that raw SQL uses bound parameters, mass assignment is restricted
    with `Fillable`, documents and backups stay on the private disk, and no
    secrets are committed.
-   The README documents installation, environment variables, owner creation,
    running the application, tests, exports, backup/restore, HTTPS hardening,
    troubleshooting and the SQLite-to-MySQL path.

## 38.5 Known limitations

-   Restore requires a file-based SQLite database. The in-memory database used
    by the test suite is intentionally not restorable.
-   HTTPS, `APP_DEBUG=false`, `php artisan optimize` and off-site backup copies
    remain deployment responsibilities, as documented in the README.
-   The single-owner model does not implement multi-user roles by design.

# 39. Implementation decisions (Phase 11 — flexible financial model)

This phase supersedes sections 10, 13, 14, 15 and 16, the rent/utility/expense
parts of sections 6, 18, 19, 22, 23, 25 and 26, and the automatic rent and
utility billing behaviour of sections 3–5 of `docs/importantchanges.md`.

## 39.1 Three separate financial concepts

-   **A. Tenant payments** (`tenant_payments`) are money actually received.
    Each receipt has a tenant, optional contract/unit, total amount, date,
    method, reference, notes and void metadata.
-   **B. Payment breakdown components** (`tenant_payment_components`) classify a
    single receipt. Each has a label, kind (rent, water, electricity, internet,
    maintenance, other), amount, `included_in_total` flag and an optional
    `bill_allocation_id`. They are never added to the payment total.
-   **C. Property bills** (`bills`) are actual supplier/property expenses with
    a dynamic category, optional amount (NULL = unknown), supplier, billing
    period, due date, consumption and optional meter reference.
-   **D. Tenant bill allocations** (`bill_allocations`) are explicit charges
    derived from a bill for selected tenants. They are settled by payment
    components linked to them; installments are multiple components across
    payments.

## 39.2 Money storage

-   New financial columns use `decimal(14,2)` in MAD. The `App\Casts\MoneyCast`
    converts between the decimal column and integer minor units used by
    `App\Support\Money`, using `bcmath`, so no binary floating point is used.
-   The existing unit/contract rent and deposit columns are converted to
    `decimal(14,2)` (`monthly_rent`, `deposit`).
-   Unknown amounts are stored as NULL, excluded from totals and shown with an
    explicit label.

## 39.3 Invariants

-   Actual money is recorded exactly once; components classify it and never add
    to it.
-   Included water/electricity components never create additional tenant debt.
-   Bill expenses and allocations are tracked separately; allocated amount never
    exceeds the known bill amount.
-   Equal/percentage allocation is unavailable while the bill amount is unknown;
    fixed/custom allocation is allowed.
-   Editing a breakdown never changes the receipt amount. Editing an allocation
    that already has payments requires confirmation and is audited.
-   Reports never double-count receipts, components, bills or allocations.

## 39.4 Reporting

-   Dashboard and reports distinguish total tenant payments received, rent
    income, included utility contributions, other included contributions, actual
    bill expenses by category, additional amounts allocated to tenants, payments
    against allocations and outstanding tenant balances.
-   Unclassified receipts are reported separately; the landlord can classify
    them later without changing the amount.

## 39.5 Migration and cleanup

-   `expense_categories` are migrated to `bill_categories`; `expenses` and
    `utility_bills` are migrated to `bills`; `rent_payments` become
    `tenant_payments` with a rent component.
-   Obsolete tables (`rent_charges`, `rent_payments`, `utility_bills`,
    `utility_payments`, `expenses`, `expense_categories`) and their screens are
    removed in this phase after migration.
-   Navigation now exposes tenant payments, bills and bill categories in place
    of rent, utility bills and expenses.

