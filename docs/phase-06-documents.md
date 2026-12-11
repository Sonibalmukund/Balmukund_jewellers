# Phase 6 - Past bills, printing, and PDF documents

Status: complete and verified.

## Delivered

- Admin-only Past Bills directory for issued invoices.
- Search by invoice number, Gujarati or English customer name, and mobile number.
- Filters for invoice date range and unpaid, partially paid, or fully paid status.
- Archive totals show the invoice total, money received, Kasar, and remaining balance separately.
- Printable bilingual invoice with customer details, items, charges, totals, payment activity, Kasar, and balance due.
- Downloadable A4 invoice PDF with embedded Gujarati regular and bold fonts.
- Printable bilingual payment receipt showing the received amount, invoice allocations, Kasar, and unapplied advance.
- Downloadable A4 payment receipt PDF.
- Print and PDF actions on invoice and receipt detail screens.
- Past Bills and Payment History navigation stays active throughout print and PDF routes.
- PDFs are generated locally with remote content disabled.
- Long invoices keep payment history rows together on a clean continuation page.

## Main implementation paths

- `app/Http/Controllers/Admin/InvoiceController.php`
- `app/Http/Controllers/Admin/PaymentController.php`
- `app/Services/PdfService.php`
- `resources/views/admin/invoices/index.blade.php`
- `resources/views/admin/invoices/print.blade.php`
- `resources/views/admin/payments/print.blade.php`
- `resources/views/layouts/print.blade.php`
- `resources/fonts/NotoSansGujarati-Regular.ttf`
- `resources/fonts/NotoSansGujarati-Bold.ttf`
- `tests/Feature/PhaseSixDocumentsTest.php`

## Routes

- `GET /admin/invoices`
- `GET /admin/invoices/{invoice}/print`
- `GET /admin/invoices/{invoice}/pdf`
- `GET /admin/payments/{payment}/print`
- `GET /admin/payments/{payment}/pdf`

All routes are protected by authenticated administrator middleware.

## Verification

- `php artisan test`: 52 tests passed, 281 assertions.
- Phase 6 feature suite: 4 tests passed, 33 assertions.
- Laravel Pint: passed.
- All Blade templates compiled successfully.
- `npm run build`: production assets built successfully.
- Composer security audit: no known vulnerability advisories.
- Invoice and payment PDFs rendered to PNG and visually inspected at 120 DPI, including Gujarati text, totals, tables, and page breaks.

## Next phase

Phase 7 adds the jewellery Gallery and its administration workflow.
