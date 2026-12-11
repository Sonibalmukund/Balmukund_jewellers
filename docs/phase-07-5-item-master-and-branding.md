# Phase 7.5 - Item Master and Balmukund Branding

Status: complete and verified.

## Item Master

- Administrator-only catalogue for gold, silver, platinum, and other jewellery items.
- English and Gujarati names, generated or manual SKU, category, purity, pricing method, default rate/price, description, image, status, and display order.
- Search plus metal and status filters.
- Protected item-image previews with replacement and removal support.
- Soft deletion and audit history for create, update, and delete operations.
- Create Bill now filters the catalogue after Gold, Silver, Platinum, or Other is selected.
- Selecting an item fills its name, purity, pricing method, and default rate or price; every value remains editable before issuing the invoice.
- Invoice items retain a billing-time snapshot, so later catalogue edits do not change old bills.
- Inactive items and metal mismatches are rejected by server-side validation.

## Brand redesign

- Transparent Balmukund Jewellers logo across login, sidebar, header, browser icon, invoice, receipt, and PDF documents.
- Burgundy-and-gold login and navigation treatment based on the approved design reference.
- Consistent luxury styling for invoice and receipt screens.
- One-page A4 invoice and payment receipt with bilingual content, gold framing, branded tables, totals, payment activity, and thank-you footer.
- Theme-matched SweetAlert confirmations and notifications for create, edit, delete, success, and validation outcomes.
- Responsive Item Master and authentication layouts.

## Main implementation paths

- `app/Models/CatalogItem.php`
- `app/Http/Controllers/Admin/CatalogItemController.php`
- `app/Http/Requests/Admin/CatalogItemRequest.php`
- `app/Services/CatalogItemService.php`
- `database/migrations/2026_11_20_000006_create_catalog_items_table.php`
- `resources/views/admin/catalog-items/`
- `resources/js/invoice-form.js`
- `resources/js/sweet-alerts.js`
- `resources/views/layouts/print.blade.php`
- `resources/css/app.css`
- `tests/Feature/PhaseSevenItemMasterTest.php`

## Verification

- `php artisan test`: 63 tests passed, 387 assertions.
- Item Master feature suite: 4 tests passed, 43 assertions.
- Laravel Pint: passed.
- Production frontend assets built successfully.
- All Blade templates compiled successfully.
- Real invoice and receipt PDFs rendered to PNG and every page was visually inspected.

## Next phase

Phase 8 adds the customer portal with each customer's invoices, balances, payment history, receipts, and gallery access.
