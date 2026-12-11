# Phase 5 - Payment collection and receipt ledger

Status: complete and verified.

## Delivered

- Admin-only Pending Payments workspace listing only issued invoices with a remaining balance.
- Oldest-due-first payment queue with invoice, customer, billed, paid, and outstanding amounts.
- Search pending balances by invoice number, Gujarati or English customer name, or mobile number.
- Dedicated Record Payment flow with customer search and Gujarati or English microphone input.
- Record Payment now matches Create Bill with inline New Customer creation and automatic selection.
- One receipt can be allocated across multiple outstanding invoices for the selected customer.
- A pending-invoice Collect action preselects the customer, invoice, due amount, and allocation.
- Reducing the received amount automatically caps prefilled allocations, so a partial payment such as ₹2,000 against a ₹39,000 due can be posted directly.
- Per-invoice Kasar records a settlement adjustment separately from money received; for example, ₹38,000 received plus ₹1,000 Kasar settles a ₹39,000 invoice without inflating collections.
- The dashboard includes a Total Kasar card based only on active posted settlements; reversing a payment removes its Kasar from the total.
- The Settle control calculates the remaining Kasar only when the administrator explicitly chooses it, so ordinary partial payments never become accidental write-offs.
- Unallocated receipt balances remain explicit customer advances when advances are enabled.
- Posted advances can be allocated later from the receipt detail page.
- Server-side enforcement prevents cross-customer allocation, invoice over-allocation, payment over-allocation, unsupported methods, future payment dates, and duplicate allocation rows.
- Idempotency keys protect receipt creation from duplicate form submission.
- Searchable Payment History with method, status, date-range, receipt, customer, mobile, and transaction-reference filters.
- Receipt detail with payment metadata, allocation lines, applied amount, unapplied advance, notes, and linked invoices.
- Auditable payment reversal that preserves the original and reversal records while removing the reversed receipt from live balances.
- Reversed receipts correctly report no live applied or unapplied balance.
- Record Payment actions added to customer ledgers and outstanding invoice summaries.
- Pending Payments and Payment History sidebar navigation now activate on their complete route groups.
- Responsive layouts for pending balances, payment entry, history filters, and receipt detail.
- Desktop invoice allocation columns fit their panel without the unnecessary horizontal scrollbar.

## Main implementation paths

- `app/Http/Controllers/Admin/PaymentController.php`
- `app/Http/Requests/Admin/StorePaymentRequest.php`
- `app/Http/Requests/Admin/AllocatePaymentRequest.php`
- `app/Http/Requests/Admin/ReversePaymentRequest.php`
- `app/Services/PaymentService.php`
- `app/Models/Payment.php`
- `resources/views/admin/payments/pending.blade.php`
- `resources/views/admin/payments/create.blade.php`
- `resources/views/admin/payments/index.blade.php`
- `resources/views/admin/payments/show.blade.php`
- `resources/js/payment-form.js`
- `resources/css/app.css`
- `tests/Feature/PhaseFivePaymentsTest.php`

## Routes

- `GET /admin/payments/pending`
- `GET /admin/payments/create`
- `POST /admin/payments`
- `GET /admin/payments`
- `GET /admin/payments/{payment}`
- `POST /admin/payments/{payment}/allocations`
- `POST /admin/payments/{payment}/reverse`

All routes are protected by the authenticated administrator middleware.

## Verification

- `php artisan test`: 48 tests passed, 248 assertions.
- Phase 5 feature suite: 11 tests covering pending balances, partial payment, Kasar settlement, prefilled collection, multi-invoice allocation, advances, later allocation, search/filtering, cross-customer rejection, reversal, and role protection.
- Laravel Pint: passed for all Phase 5 PHP changes.
- All Blade templates compiled successfully.
- `npm run build`: production assets built successfully.

## Deferred to Phase 6

Phase 6 can add the complete Past Bills directory, invoice search and filtering, invoice printing, and Gujarati-capable PDF output on the issued-invoice and payment foundations.
