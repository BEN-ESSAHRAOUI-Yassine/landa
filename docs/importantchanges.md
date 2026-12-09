# Update the Property Management App Specification

Read the existing `OPENCODE_PROPERTY_MANAGER_SPEC.md` and update the application requirements and implementation plan according to the instructions below.

Do not blindly follow any existing requirements that conflict with these changes. These instructions override the previous rent, utility billing, and tenant charge requirements.

## 1. Remove automatic rent accounting

I do NOT want a traditional rent accounting system that automatically generates monthly rent obligations or assumes every active tenant owes rent.

Remove or redesign:

- Automatic monthly rent generation.
- Automatic rent invoices.
- Automatic rent arrears based only on an active contract.
- Mandatory separate rent and utility payments.
- Any assumption that all tenants have the same payment arrangement.

I want to record what tenants actually pay and decide manually how bills and expenses are allocated.

## 2. Flexible tenant payment arrangements

Different tenants can have different agreements.

For example:

**Tenant A — Room with utilities included**

The tenant pays 1,000 DH per month:

- Room rent: 900 DH
- Water included: 50 DH
- Electricity included: 50 DH
- Total: 1,000 DH

The tenant owes and pays 1,000 DH, not 1,100 DH. The water and electricity portions are included in the total, not additional charges.

**Tenant B — Rent without utilities included**

The tenant pays:

- Room rent: 900 DH
- Water and electricity are charged separately when applicable.

**Tenant C — Custom arrangement**

The landlord can define any breakdown, such as:

- Rent: 800 DH
- Water: 30 DH
- Electricity: 40 DH
- Internet: 30 DH
- Total: 900 DH

The application must support different arrangements for every tenant, room, or contract.

## 3. Payment breakdown feature

When recording a tenant payment, allow the landlord to enter the total amount received and optionally divide it into components.

Each component should have:

- A description or category.
- An amount.
- An indication of whether it is included in the agreed total or is an additional charge.

Allow unlimited custom components.

Examples:

- Rent
- Water included
- Electricity included
- Internet included
- Maintenance contribution
- Other custom contributions

The sum of the components must match the payment total when the landlord chooses to provide a complete breakdown.

The landlord must also be able to record a payment without a breakdown.

Important accounting rules:

- Record the actual payment only once.
- Never count the component amounts as additional money received.
- Included utilities must not create separate tenant debts.
- Reports can show rent income and included utility contributions separately.
- The total money received must always match the actual payment amount.
- Editing a breakdown must not accidentally change the actual amount received.

## 4. Manual bills and tenant allocation

Create a universal manual bill management system.

The landlord can manually add bills such as:

- Water
- Electricity
- Maintenance
- Internet
- Cleaning
- Building expenses
- Repairs
- Other custom bill categories

For each bill, allow:

- Bill title and category.
- Property and optional unit/room.
- Supplier or provider.
- Total amount, which may initially be unknown.
- Billing period and due date.
- Invoice attachment.
- Notes.
- Optional meter reading or consumption information for utility bills.

The landlord explicitly chooses which tenants are responsible for the bill.

Support allocation methods:

- Equal split.
- Percentage split.
- Fixed amount per tenant.
- Custom manual allocation.

Display:

- Total bill amount.
- Total allocated.
- Remaining unallocated amount.
- Each tenant's share.
- Each tenant's payment status.

Support partial payments and multiple payments per tenant allocation.

Do not automatically charge every tenant in a property.

## 5. Included utilities must not be charged twice

This is a critical business rule.

When a tenant's payment includes water or electricity, the included amount is a contribution already paid by that tenant.

For example:

- Tenant pays 1,000 DH.
- 900 DH is classified as rent.
- 50 DH is classified as included water.
- 50 DH is classified as included electricity.

If the landlord later records a 300 DH water bill, the app must not automatically charge that tenant again for the included water portion.

The landlord can still:

- Record the actual 300 DH water bill.
- View included water contributions received from tenants.
- Compare contributions with actual water expenses.
- Decide manually whether any additional amount should be distributed among tenants.

Included contributions and actual supplier bills must be tracked separately.

Do not automatically subtract included contributions from a supplier bill or automatically distribute a remaining balance unless the landlord explicitly requests that action.

## 6. Separate three financial concepts

Keep these concepts distinct throughout the application:

**A. Tenant payments**

Money actually received from tenants, including the optional payment breakdown.

**B. Property bills**

Actual expenses billed by suppliers or service providers, such as electricity and water.

**C. Additional tenant charges**

Amounts from bills that the landlord explicitly decides to allocate to tenants.

Never confuse these concepts or double-count them in reports.

## 7. Unknown bill amounts

Allow bills to be saved even when the amount is unknown.

- Store an unknown amount as NULL, never as zero.
- Do not include unknown amounts in monetary totals or averages.
- Still display them in bill lists and counts.
- Allow the amount to be entered later.
- Do not change tenant payment status just because the bill amount becomes known.
- Do not calculate percentage or equal allocations until the total is known.
- Allow the landlord to enter custom fixed allocations where appropriate.

## 8. Payment and allocation history

Maintain a history of:

- Tenant payments.
- Payment breakdowns.
- Bill allocations.
- Partial payments.
- Payment dates and methods.
- References and receipts.
- Changes to allocations.

Preserve the historical tenant and allocation details if a tenant moves out or a contract ends.

If an allocation is edited after payments have already been recorded, require confirmation and preserve the history.

## 9. Reports

Provide reports that distinguish:

- Total tenant payments received.
- Rent income.
- Included water contributions.
- Included electricity contributions.
- Other included contributions.
- Actual water expenses.
- Actual electricity expenses.
- Other property expenses.
- Additional amounts charged to tenants.
- Tenant payments against allocated bills.
- Outstanding tenant balances.

Never double-count a payment and its breakdown components.

## 10. User interface

Make the application simple and practical for a private landlord.

The tenant profile should show:

- Tenant and room details.
- Payment arrangement.
- Agreed total payment, if applicable.
- Included components.
- Payment history.
- Outstanding additional charges.
- Documents and receipts.

The payment form should make it easy to:

1. Select a tenant.
2. Enter the amount actually received.
3. Optionally add a breakdown.
4. Save the payment.

The bill form should make it easy to:

1. Add a bill.
2. Select the property or room.
3. Choose responsible tenants.
4. Choose an allocation method.
5. Review each tenant's share.
6. Confirm the allocation.

## 11. Technical and data integrity requirements

Adapt the database schema and application architecture to support these requirements.

Use appropriate separate records for:

- Tenant payments.
- Payment breakdown components.
- Property bills.
- Tenant bill allocations.
- Payments against tenant bill allocations.
- Payment receipts and bill documents.

Use database transactions for financial operations.

Use decimal monetary columns, not floating-point values.

Use MAD as the default currency.

Keep the system single-user and private. Do not add public registration or unnecessary multi-tenant SaaS architecture.

Preserve the existing technical stack and other valid requirements in the original specification unless they conflict with these changes.

## 12. Implementation instructions

Before coding:

1. Review the existing specification.
2. Identify every requirement that conflicts with this update.
3. Update the specification and database design.
4. Explain the revised financial model and its relationships.
5. Identify any migrations or existing code that must change.

Then implement in phases, starting with the database structure and core financial workflows.

Add tests for these important cases:

- A tenant pays 1,000 DH, broken down into 900 DH rent, 50 DH water, and 50 DH electricity.
- The payment total remains 1,000 DH, not 1,100 DH.
- Included water and electricity do not automatically create additional tenant debts.
- Another tenant can pay rent separately and receive manual utility allocations.
- Different tenants can have different payment arrangements.
- A landlord can manually split a 300 DH water bill among selected tenants.
- The landlord can leave part of a bill unallocated.
- A tenant can pay an allocation in multiple installments.
- Unknown bill amounts are stored as NULL and excluded from monetary totals.
- Changing a payment breakdown does not duplicate or alter the actual received payment.
- Reports do not double-count payment components or supplier expenses.

**Final principle:** The landlord controls how payments are classified and which tenants are charged for each bill. The application records, calculates, and reports those decisions. It must never invent rent obligations or charge tenants automatically.
