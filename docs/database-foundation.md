# Balmukund Jewellers database foundation

## Repository audit

The repository started as a Laravel 12.73 skeleton (which satisfies Laravel 11+) with only the stock `users`, password reset, sessions, cache, jobs, and failed-jobs migrations. The only model was `User`; there were no billing, customer, payment, gallery, settings, or audit tables and no conflicting application code.

The configured MySQL database is `balmukund`. It currently has no Laravel migration table and `SHOW TABLES` returned no tables. No migration was run against that configured database during implementation. Automated verification used SQLite in memory, so existing MySQL data was not changed.

The workstation CLI is PHP 8.2.12, not PHP 8.3. The implementation avoids 8.2-only behavior and targets PHP 8.3, but deployment should use PHP 8.3 and re-run the suite there.

## Finalized business rules

- Duplicate matching uses a normalized Indian mobile number. `BILLING_DUPLICATE_MOBILE_POLICY` accepts `reject` (default), `warn`, or `allow`. `warn` permits creation and expects the UI to display `CustomerService::duplicates()` before submit. Because duplicates can be allowed, the database index is intentionally non-unique.
- GST/tax is disabled by default. Non-zero tax is rejected until `BILLING_TAX_ENABLED=true`. The schema stores a tax snapshot without assuming a GST calculation that the business has not approved.
- Invoice numbers are `BJ-YYYY-000001`; receipt numbers are `RCP-YYYY-000001`. A per-document/year row is locked in the same database transaction, and final numbers also have unique constraints.
- Posted payment amounts not yet allocated to an invoice are explicit advances. Set `BILLING_ALLOW_ADVANCES=false` to require complete allocation.
- An allocation can never exceed either the posted payment remainder or the locked invoice outstanding balance. Invoice locks are acquired in numeric order to reduce deadlocks.
- Reversal preserves both the original payment and a linked reversal record. Reversed payments no longer contribute to allocations, receipts, or dashboard collections.
- Issued invoices and financial records are not deleted. Invoice void and payment reversal are auditable state changes. An invoice with a posted allocation must have its payment reversed/reallocated before voiding.
- Old-gold exchange and refunds are not modeled because their valuation/accounting rules were not supplied.

## ERD

```mermaid
erDiagram
    users ||--o| customers : login_for
    users ||--o{ invoices : creates
    users ||--o{ payments : receives
    customers ||--o{ invoices : billed
    customers ||--o{ payments : pays
    invoices ||--|{ invoice_items : contains
    invoices ||--o{ invoice_charges : has
    invoice_items ||--o{ invoice_charges : optionally_scopes
    payments ||--o{ payment_allocations : allocates
    invoices ||--o{ payment_allocations : receives
    payments ||--o{ payments : reverses
    gallery_folders ||--o{ gallery_folders : contains
    gallery_folders ||--o{ gallery_images : contains
    users ||--o{ audit_logs : acts
```

## Tables and important columns

| Table | Purpose and important columns |
|---|---|
| `users` | Authentication, `role`, last-login metadata. Customer credentials are never auto-created. |
| `customers` | Optional unique `user_id`, Gujarati/English name and address, display mobile, indexed normalized mobile, email. |
| `document_sequences` | Locked counters keyed by document type and year. |
| `invoices` | Customer, unique number, date, immutable issued total snapshots, state, creator, void metadata. |
| `invoice_items` | Item/metal/purity, quantity, grams, rate, pricing mode, tag price, calculated line total and display position. |
| `invoice_charges` | Only present charges, including optional hallmark/making/other charges, optionally attached to an item. |
| `payments` | Receipt, customer, amount/method/reference, idempotency key, receiver, status and reversal linkage. |
| `payment_allocations` | Many-to-many payment-to-invoice ledger with a unique pair, fixed-decimal received amount, and a separately auditable settlement adjustment (`settlement_adjustment`, shown as Kasar). |
| `gallery_folders` | Self-referencing nested folders, sibling slug uniqueness and safe restrictive deletion. |
| `gallery_images` | Generated storage path, disk, MIME, bytes, dimensions, text metadata and order. |
| `settings` | Unique key with JSON value/metadata for shop, print, tax and UI settings. Secrets do not belong here. |
| `audit_logs` | Actor, action, entity identity, scrubbed before/after JSON, IP and append-only timestamp. |

Money columns are `DECIMAL(14,2)`, item weight is `DECIMAL(12,3)`, and calculations use BCMath. The server recalculates every line and total rather than trusting browser totals.

## Application integration

- **Bootstrap 5 dashboard:** call `DashboardService::totals()` for customer count, issued bills, billed, received, outstanding, advances, and today’s collections. Format the returned decimal strings for INR only at the view layer.
- **Create Bill:** submit item and optional charge arrays to `InvoiceService::create()`. Pass either `customer_id` or a `customer` payload. The service creates the customer and invoice atomically.
- **Pending Payments:** use `PaymentService::record()` for a new receipt or `allocate()` to apply an existing advance later. One receipt can allocate across many invoices.
- **Past Bills / customer ledger:** query `Invoice::issued()->withPaymentSummary()` and eager-load `customer`, `items`, `charges`, and `paymentAllocations.payment` to avoid N+1 queries. `Customer::withBalances()` supplies customer-level aggregates.
- **Customer portal/API:** Laravel policy discovery plus `Gate::before` gives admins access while customer users may view only invoices, payments, and customer records linked through their single customer profile. Controllers must call `authorize()`.
- **Gujarati print/PDF:** load only real charge rows, use `name_gu/address_gu` with English fallback, and render issued snapshot totals. Embed a Gujarati-capable font such as Noto Sans Gujarati in the eventual PDF renderer. PDF/UI code is deliberately not claimed as implemented here.
- **Gallery:** authorize admin upload in the controller, then call `GalleryImageService::store()`. It validates content-derived MIME/size and generates a non-user-controlled path. `GalleryFolderService::move()` rejects cycles.
- **PWA/mobile:** expose the same services behind versioned API controllers and use the payment idempotency key on retryable requests.

## Migration and rollback

Back up and inspect the target database first, then run:

```powershell
php artisan migrate --pretend
php artisan migrate
php artisan db:seed --class=BalmukundDemoSeeder
php artisan test
```

The demo seeder uses clearly marked dummy data and creates an admin account whose password must be changed immediately. Do not run it in production.

Rollback the last batch only when it contains no production financial data:

```powershell
php artisan migrate:rollback
```

For a populated production database, never roll back/drop these tables. Deploy a forward-only corrective migration instead. MySQL 8 with `utf8mb4` and strict mode is expected.
