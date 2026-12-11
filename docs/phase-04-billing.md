# Phase 4 - Billing and invoice creation

Status: complete and verified.

## Delivered

- Admin-only Create Bill workflow with customer selection, invoice date, notes, and authoritative server validation.
- Customer search by Gujarati name, English name, or mobile number.
- Speech-to-text buttons for customer search and bilingual customer-name fields, with Gujarati and English language selection.
- Inline customer creation in a Bootstrap modal; a successful create automatically selects the new customer for the bill.
- Dynamic gold and silver invoice rows with metal, purity, quantity, weight, rate, pricing type, tag price, and live amount calculation.
- Manual fixed pricing can retain weight and rate as reference values while using the entered fixed amount as the invoice line total.
- Typing a manual item price automatically changes that row from weight pricing to Manual fixed and updates its amount immediately.
- Jewellery descriptions support Gujarati or English microphone dictation directly inside each item row.
- Custom-charge names support Gujarati or English microphone dictation through a per-section language selector.
- A customer search with no matches opens the quick-create popup and prefills the searched name; the created customer is selected automatically.
- Create Invoice now surfaces the missing customer or required item description instead of failing without an actionable message.
- Native browser and custom JavaScript validation messages are shown in Gujarati across login, customer, billing, and inline-customer forms.
- Weight-based and fixed/piece pricing with decimal-safe browser calculations and BCMath-backed server totals.
- Optional hallmark and custom charges, discount, configured tax handling, and live grand-total/due summary.
- Optional initial payment with payment method, date, reference, and atomic allocation to the new invoice.
- Transactional invoice creation: invoice, items, charges, payment, allocation, document sequence, and audit records commit or roll back together.
- Issued-invoice summary with customer details, itemized jewellery, charges, totals, paid amount, due amount, and payment status.
- Create Bill sidebar navigation becomes active automatically on billing routes.

## Voice input behavior

- Voice input uses the browser Web Speech API (`SpeechRecognition` / `webkitSpeechRecognition`).
- The administrator must press the microphone button and allow browser microphone access before recognition starts.
- Recognized text fills the selected search or name field and triggers its normal input/change behavior.
- Laravel does not record or store microphone audio; the application receives only the recognized text exposed by the browser.
- Unsupported browsers disable the microphone button, while normal keyboard input remains available.
- Current Chromium-based Chrome and Edge browsers provide the best compatibility.

## Main implementation paths

- `app/Http/Controllers/Admin/InvoiceController.php`
- `app/Http/Requests/Admin/StoreInvoiceRequest.php`
- `app/Services/BillingService.php`
- `app/Services/InvoiceService.php`
- `app/Services/PaymentService.php`
- `resources/views/admin/invoices/create.blade.php`
- `resources/views/admin/invoices/show.blade.php`
- `resources/js/invoice-form.js`
- `resources/js/voice-input.js`
- `resources/css/app.css`
- `tests/Feature/PhaseFourBillingTest.php`

## Routes

- `GET /admin/invoices/create`
- `POST /admin/invoices`
- `GET /admin/invoices/{invoice}`
- `POST /admin/customers/inline`

All routes are protected by the authenticated administrator middleware.

## Verification

- `php artisan test`: 36 tests passed, 175 assertions.
- Laravel Pint: passed.
- All Blade templates compiled successfully.
- `npm run build`: production assets built successfully.
- Desktop browser QA at 1440 x 900: mixed-metal row entry, live totals, sticky submission bar, and issued-invoice presentation verified.
- Mobile browser QA at 390 x 844: customer voice-search controls, responsive Create Bill form, and stacked issued-invoice presentation verified.
- Follow-up browser QA: manual fixed pricing retained weight/rate values, used the manually entered amount for live totals, and rendered the dynamic custom-charge mic correctly on desktop and mobile.
- Customer-flow browser QA: unknown searches opened the quick-create modal with the correct English/Gujarati name field prefilled; the item-description mic and automatic manual-price selection were verified responsively.
- Browser console: no errors on the Create Bill or issued-invoice screens.
- The microphone control was visually and structurally verified without activating a real microphone permission prompt.

## Deferred to Phase 5

Phase 5 can build the dedicated payment collection, pending-payment, and payment-history screens on the payment and allocation foundation already used by the billing flow.
