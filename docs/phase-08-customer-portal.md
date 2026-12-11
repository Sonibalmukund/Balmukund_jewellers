# Phase 8 - Customer Portal

Phase 8 provides a protected, read-only customer workspace backed by the same invoices, payments, receipts, Kasar adjustments, and gallery records used by the admin application.

## Delivered

- Customer dashboard with invoice count, billed total, payments received, Kasar, pending balance, and available advance.
- Recent invoice and payment summaries with direct detail links.
- Searchable and filterable customer invoice history.
- Customer invoice detail with items, totals, payment activity, print view, and PDF download.
- Searchable payment history with allocation, Kasar, advance, printable receipt, and PDF download.
- Read-only jewellery gallery with nested collection browsing, search, and protected image previews.
- Role-aware shared navigation, header identity, and customer workspace labels.
- Strict record ownership enforcement through invoice and payment policies.
- Customer routes reject admin accounts, unlinked customer accounts, and guests.

## Security boundary

Every invoice and payment detail, print, and PDF request is authorized against the authenticated user's linked customer profile. List and dashboard queries are restricted by `customer_id`, so records belonging to another customer never enter the result set.

Gallery management remains admin-only. Customers can browse and preview existing catalogue content but cannot create folders, upload images, edit metadata, or delete files.

## Verification

- Phase 8 feature suite covers dashboard isolation, invoice ownership, receipt ownership, print/PDF access, gallery read-only behavior, role protection, unlinked accounts, and guest redirects.

## Next phase

Phase 9 reports, exports, and business settings are now complete.

## Customer onboarding

- Open **Customers**, create or edit a customer, and enable **Allow customer login**.
- Enter a unique login email and a password of at least eight characters.
- The customer signs in at `/customer/login` and can only access records linked to that customer profile.
