@extends('layouts.app', [
    'pageTitle' => 'Record Payment',
    'breadcrumbs' => ['Dashboard' => route('admin.dashboard'), 'Pending Payments' => route('admin.payments.pending'), 'Record Payment' => null],
])

@php
    $preferredInvoice = $invoices->firstWhere('id', $preferredInvoiceId);
    $preferredDue = $preferredInvoice
        ? bcsub(bcsub((string) $preferredInvoice->grand_total, (string) ($preferredInvoice->paid_total ?? 0), 2), (string) ($preferredInvoice->settlement_adjustment_total ?? 0), 2)
        : '';
@endphp

@section('content')
    <x-ui.page-heading title="Record payment" kicker="New receipt"
        subtitle="Issue one receipt and allocate it across one or more outstanding invoices." />

    @if ($errors->any())
        <div class="alert alert-danger" role="alert"><strong>Please review the payment.</strong><ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('admin.payments.store') }}" id="paymentForm"
          data-swal-confirm data-swal-action="create" data-swal-title="Record this payment?"
          data-swal-text="Confirm the received amount, Kasar, and invoice allocation before posting the receipt."
          data-customer-search-url="{{ route('admin.customers.search') }}"
          data-inline-customer-url="{{ route('admin.customers.inline.store') }}"
          data-allow-advances="{{ $allowAdvances ? '1' : '0' }}">
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) Str::uuid()) }}">

        <section class="panel-card billing-section mb-4" aria-labelledby="payment-customer-heading">
            <div class="panel-header">
                <div><span class="section-kicker">Customer</span><h2 id="payment-customer-heading">Select customer</h2></div>
                <button type="button" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-2" data-payment-new-customer data-bs-toggle="modal" data-bs-target="#paymentCustomerModal"><x-ui.icon name="plus" /> New customer</button>
            </div>
            <div class="billing-section-body">
                <input type="hidden" name="customer_id" id="payment_customer_id" value="{{ old('customer_id', $selectedCustomer?->id) }}" required>
                @if ($selectedCustomer)
                    <div class="selected-customer">
                        <span class="selected-customer-icon"><x-ui.icon name="check" /></span>
                        <div><small>Selected customer</small><strong dir="auto">{{ $selectedCustomer->display_name }}</strong><span>{{ $selectedCustomer->mobile }}</span></div>
                        <a href="{{ route('admin.payments.create') }}" class="btn btn-sm btn-link ms-auto">Change</a>
                    </div>
                @else
                    <div class="customer-lookup" id="paymentCustomerLookup">
                        <label for="payment_customer_search" class="form-label">Search name or mobile</label>
                        <div class="customer-search-row">
                            <div class="input-group customer-search-group">
                                <span class="input-group-text" aria-hidden="true">⌕</span>
                                <input id="payment_customer_search" class="form-control" autocomplete="off" placeholder="Type or speak customer name..." aria-controls="paymentCustomerResults">
                                <button type="button" class="btn voice-button" data-voice-input data-voice-target="#payment_customer_search" data-voice-language-select="#paymentVoiceLanguage" aria-label="Speak customer name"><x-ui.icon name="mic" /></button>
                            </div>
                            <select id="paymentVoiceLanguage" class="form-select voice-language" aria-label="Voice language"><option value="gu-IN">ગુજરાતી</option><option value="en-IN">English</option></select>
                        </div>
                        <div id="paymentCustomerResults" class="customer-results payment-customer-results" role="listbox" hidden></div>
                        <div class="form-text">Select a customer to load their outstanding invoices.</div>
                    </div>
                @endif
            </div>
        </section>

        @if ($selectedCustomer)
            <div class="row g-4 mb-4">
                <div class="col-12 col-xl-7">
                    <section class="panel-card billing-section h-100" aria-labelledby="allocation-heading">
                        <div class="panel-header"><div><span class="section-kicker">Allocation</span><h2 id="allocation-heading">Apply to invoices</h2></div><span class="record-count">{{ $invoices->count() }} pending</span></div>
                        @if ($invoices->isEmpty())
                            <x-ui.empty-state title="No outstanding invoices" message="You can still record this receipt as a customer advance." />
                        @else
                            <div class="table-responsive">
                                <table class="table app-table allocation-table align-middle mb-0">
                                    <thead><tr><th>Invoice</th><th>Date</th><th class="text-end">Due</th><th>Payment allocation</th><th>Kasar</th></tr></thead>
                                    <tbody>
                                    @foreach ($invoices as $index => $invoice)
                                        @php($due = bcsub(bcsub((string) $invoice->grand_total, (string) ($invoice->paid_total ?? 0), 2), (string) ($invoice->settlement_adjustment_total ?? 0), 2))
                                        @php($defaultAmount = (int) old('allocations.'.$index.'.invoice_id') === $invoice->id ? old('allocations.'.$index.'.amount') : ($invoice->id === $preferredInvoiceId ? $due : ''))
                                        @php($defaultAdjustment = (int) old('allocations.'.$index.'.invoice_id') === $invoice->id ? old('allocations.'.$index.'.settlement_adjustment') : '')
                                        <tr data-allocation-row data-due="{{ $due }}" data-auto-allocation="{{ $invoice->id === $preferredInvoiceId ? '1' : '0' }}">
                                            <td><a class="table-primary-link" href="{{ route('admin.invoices.show', $invoice) }}">{{ $invoice->invoice_number }}</a><input type="hidden" name="allocations[{{ $index }}][invoice_id]" value="{{ $invoice->id }}"></td>
                                            <td>{{ $invoice->invoice_date->format('d M Y') }}</td>
                                            <td class="text-end amount-cell">₹{{ number_format((float) $due, 2) }}</td>
                                            <td><div class="input-group input-group-sm allocation-input"><span class="input-group-text">₹</span><input class="form-control" data-allocation-amount name="allocations[{{ $index }}][amount]" type="number" min="0" max="{{ $due }}" step="0.01" inputmode="decimal" value="{{ $defaultAmount }}"><button class="btn btn-outline-secondary" type="button" data-fill-due>Full</button></div></td>
                                            <td><div class="input-group input-group-sm adjustment-input"><span class="input-group-text">₹</span><input class="form-control" data-adjustment-amount name="allocations[{{ $index }}][settlement_adjustment]" type="number" min="0" max="{{ $due }}" step="0.01" inputmode="decimal" value="{{ $defaultAdjustment }}" placeholder="0.00"><button class="btn btn-outline-secondary" type="button" data-fill-kasar title="Settle the remaining invoice balance as kasar">Settle</button></div></td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </section>
                </div>

                <div class="col-12 col-xl-5">
                    <section class="panel-card billing-section payment-entry-card" aria-labelledby="payment-details-heading">
                        <div class="panel-header"><div><span class="section-kicker">Receipt</span><h2 id="payment-details-heading">Payment details</h2></div></div>
                        <div class="billing-section-body">
                            <div class="mb-3"><label for="payment_amount" class="form-label">Amount received <span class="required-mark">*</span></label><div class="input-group"><span class="input-group-text">₹</span><input id="payment_amount" name="amount" class="form-control" type="number" min="0.01" step="0.01" inputmode="decimal" value="{{ old('amount', $preferredDue) }}" required></div></div>
                            <div class="row g-3 mb-3">
                                <div class="col-12 col-sm-6"><label for="payment_method" class="form-label">Method <span class="required-mark">*</span></label><select id="payment_method" name="payment_method" class="form-select" required><option value="">Select</option>@foreach(['cash'=>'Cash','upi'=>'UPI','bank_transfer'=>'Bank transfer','card'=>'Card'] as $value=>$label)<option value="{{ $value }}" @selected(old('payment_method')===$value)>{{ $label }}</option>@endforeach</select></div>
                                <div class="col-12 col-sm-6"><label for="paid_at" class="form-label">Payment date <span class="required-mark">*</span></label><input id="paid_at" name="paid_at" class="form-control" type="date" max="{{ today()->format('Y-m-d') }}" value="{{ old('paid_at', today()->format('Y-m-d')) }}" required></div>
                            </div>
                            <div class="mb-3"><label for="transaction_reference" class="form-label">Transaction reference <span class="optional-label">Optional</span></label><input id="transaction_reference" name="transaction_reference" class="form-control" maxlength="255" value="{{ old('transaction_reference') }}" placeholder="UPI or bank reference"></div>
                            <div class="mb-3"><label for="payment_notes" class="form-label">Notes <span class="optional-label">Optional</span></label><textarea id="payment_notes" name="notes" class="form-control" rows="3" maxlength="2000">{{ old('notes') }}</textarea></div>

                            <div class="payment-allocation-summary" aria-live="polite">
                                <div><span>Payment</span><strong id="paymentAmountSummary">₹0.00</strong></div>
                                <div><span>Allocated</span><strong id="allocatedAmountSummary">₹0.00</strong></div>
                                <div><span>Kasar</span><strong id="adjustmentAmountSummary">₹0.00</strong></div>
                                <div><span>Invoice settlement</span><strong id="settlementAmountSummary">₹0.00</strong></div>
                                <div class="advance-line"><span>Unapplied advance</span><strong id="advanceAmountSummary">₹0.00</strong></div>
                            </div>
                            @if ($allowAdvances)<p class="form-text mb-0">Any unallocated payment is kept as customer advance. Kasar settles part of an invoice but is not counted as money received.</p>@else<p class="form-text text-danger mb-0">The complete payment must be allocated. Kasar is recorded separately.</p>@endif
                        </div>
                    </section>
                </div>
            </div>

            <div class="billing-submit-bar payment-submit-bar">
                <div><small>Receipt total</small><strong id="paymentSubmitTotal">₹0.00</strong></div>
                <a href="{{ route('admin.payments.pending') }}" class="btn btn-outline-secondary">Cancel</a>
                <button class="btn btn-gold" type="submit"><x-ui.icon name="check" /> Record payment</button>
            </div>
        @endif
    </form>

    <div class="modal fade" id="paymentCustomerModal" tabindex="-1" aria-labelledby="paymentCustomerModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content">
            <form id="paymentInlineCustomerForm">
                <div class="modal-header"><div><span class="section-kicker">Quick add</span><h2 class="modal-title h5" id="paymentCustomerModalTitle">Create and select customer</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                <div class="modal-body">
                    <div class="alert alert-info d-none" id="paymentInlineCustomerPrompt" role="status"></div>
                    <div class="alert alert-danger d-none" id="paymentInlineCustomerErrors" role="alert"></div>
                    <div class="row g-3">
                        <div class="col-12 col-md-6"><label for="payment_inline_name_en" class="form-label">English name</label><div class="input-group"><input id="payment_inline_name_en" name="name_en" class="form-control"><button type="button" class="btn voice-button" data-voice-input data-voice-target="#payment_inline_name_en" data-voice-lang="en-IN" aria-label="Speak English customer name"><x-ui.icon name="mic" /></button></div></div>
                        <div class="col-12 col-md-6"><label for="payment_inline_name_gu" class="form-label">Gujarati name</label><div class="input-group"><input id="payment_inline_name_gu" name="name_gu" class="form-control" lang="gu"><button type="button" class="btn voice-button" data-voice-input data-voice-target="#payment_inline_name_gu" data-voice-lang="gu-IN" aria-label="Speak Gujarati customer name"><x-ui.icon name="mic" /></button></div></div>
                        <div class="col-12 col-md-6"><label for="payment_inline_mobile" class="form-label">Mobile number</label><input id="payment_inline_mobile" name="mobile" class="form-control" inputmode="tel" required></div>
                        <div class="col-12 col-md-6"><label for="payment_inline_email" class="form-label">Email <span class="optional-label">Optional</span></label><input id="payment_inline_email" name="email" type="email" class="form-control"></div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-gold">Create and select</button></div>
            </form>
        </div></div>
    </div>
@endsection
