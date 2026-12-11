# Phase 3 - Customer management

Status: complete and verified.

## Delivered

- Admin-only customer directory with bilingual name, mobile, invoice count, received amount, outstanding amount, and actions.
- Search by Gujarati name, English name, formatted mobile, or normalized mobile.
- Bootstrap pagination with 15 customers per page and query-string preservation.
- Create and edit forms for Gujarati/English name and address, mobile, and optional email.
- At least one customer name is required; mobile is validated as a normalized 10-digit Indian number.
- Immediate JavaScript duplicate-mobile feedback plus authoritative transactional server validation.
- Duplicate checking honors `BILLING_DUPLICATE_MOBILE_POLICY` and excludes the current record during edits.
- Customer creation never creates login credentials automatically.
- Customer ledger page with billed, received, outstanding, advance, contact details, issued invoices, payment status, and chronological payment activity.
- JSON duplicate endpoint and customer lookup endpoint prepared for inline customer selection in the billing phase.
- Customer create/update audit records with the acting administrator.
- No delete route, preserving customers referenced by financial history.
- Customer sidebar navigation becomes active automatically on every customer-management route.

## Main implementation paths

- `app/Http/Controllers/Admin/CustomerController.php`
- `app/Http/Requests/Admin/CustomerRequest.php`
- `app/Services/CustomerService.php`
- `app/Models/Customer.php`
- `resources/views/admin/customers/index.blade.php`
- `resources/views/admin/customers/create.blade.php`
- `resources/views/admin/customers/edit.blade.php`
- `resources/views/admin/customers/show.blade.php`
- `resources/views/admin/customers/_form.blade.php`
- `resources/js/customer-form.js`
- `resources/css/app.css`
- `tests/Feature/PhaseThreeCustomerTest.php`

## Routes

- `GET /admin/customers`
- `GET|POST /admin/customers/create` / `/admin/customers`
- `GET /admin/customers/{customer}`
- `GET|PUT /admin/customers/{customer}/edit` / `/admin/customers/{customer}`
- `GET /admin/customers/check-duplicate`
- `GET /admin/customers/search`

There is intentionally no customer delete endpoint.

## Verification

- `php artisan test`: 27 tests passed, 117 assertions.
- Laravel Pint: passed.
- All Blade templates compiled successfully.
- `npm run build`: production assets built successfully.
- Desktop browser QA: directory and complete customer ledger verified at 1440 x 900.
- Mobile browser QA: directory search, add-customer action, bilingual form, and stacked form controls verified at 390 x 844.
- Gujarati names and addresses rendered correctly.

## Deferred to Phase 4

The billing phase will consume the customer lookup endpoint, provide inline customer creation from Create Bill, auto-select the newly created customer, and build dynamic mixed-metal invoice rows.
