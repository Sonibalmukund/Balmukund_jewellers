@extends('layouts.app', [
    'pageTitle' => 'Create Bill',
    'breadcrumbs' => ['Dashboard' => route('admin.dashboard'), 'Create Bill' => null],
])

@php
    $initialItems = old('items', [[
        'catalog_item_id' => '', 'item_name' => '', 'metal_type' => 'gold', 'purity' => '22K/916', 'quantity' => 1,
        'weight_grams' => '', 'rate_per_gram' => '', 'pricing_type' => 'weight', 'tag_price' => '',
    ]]);
    $initialCharges = old('charges', []);
@endphp

@section('content')
    <x-ui.page-heading title="Create bill" kicker="New invoice"
        subtitle="Select reusable catalogue items by metal, or enter a custom jewellery item." />

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <strong>Please review the bill.</strong>
            <ul class="mb-0 mt-2">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.invoices.store') }}" id="invoiceForm"
          data-swal-confirm data-swal-action="create" data-swal-title="Issue this bill?"
          data-swal-text="Confirm the customer, jewellery items, totals, and initial payment before issuing the invoice."
          data-customer-search-url="{{ route('admin.customers.search') }}"
          data-inline-customer-url="{{ route('admin.customers.inline.store') }}"
          data-tax-enabled="{{ $taxEnabled ? '1' : '0' }}">
        @csrf

        <div class="alert alert-danger d-none" id="billingFormMessage" role="alert"></div>

        <section class="panel-card billing-section mb-4" aria-labelledby="bill-customer-heading">
            <div class="panel-header">
                <div><span class="section-kicker">Customer</span><h2 id="bill-customer-heading">Select customer</h2></div>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#inlineCustomerModal">
                    <x-ui.icon name="plus" /> New customer
                </button>
            </div>
            <div class="billing-section-body">
                <input type="hidden" name="customer_id" id="customer_id" value="{{ old('customer_id', $selectedCustomer?->id) }}" required>
                <div id="selectedCustomer" class="selected-customer {{ old('customer_id', $selectedCustomer?->id) ? '' : 'd-none' }}">
                    <span class="selected-customer-icon"><x-ui.icon name="check" /></span>
                    <div><small>Selected customer</small><strong id="selectedCustomerName">{{ $selectedCustomer?->display_name }}</strong><span id="selectedCustomerMobile">{{ $selectedCustomer?->mobile }}</span></div>
                    <button type="button" class="btn btn-sm btn-link ms-auto" id="changeCustomer">Change</button>
                </div>
                <div id="customerLookup" class="customer-lookup {{ old('customer_id', $selectedCustomer?->id) ? 'd-none' : '' }}">
                    <label for="customer_search" class="form-label">Search name or mobile</label>
                    <div class="customer-search-row">
                        <div class="input-group customer-search-group">
                            <span class="input-group-text" aria-hidden="true">⌕</span>
                            <input id="customer_search" class="form-control" autocomplete="off" placeholder="Type or speak customer name..." aria-controls="customerResults" aria-autocomplete="list">
                            <button type="button" class="btn voice-button" data-voice-input data-voice-target="#customer_search" data-voice-language-select="#voiceLanguage" aria-label="Speak customer name"><x-ui.icon name="mic" /></button>
                        </div>
                        <select id="voiceLanguage" class="form-select voice-language" aria-label="Voice language">
                            <option value="gu-IN">ગુજરાતી</option>
                            <option value="en-IN">English</option>
                        </select>
                    </div>
                    <div id="customerResults" class="customer-results" role="listbox" hidden></div>
                    <div class="form-text">Tap the mic and speak a name, or type at least two characters.</div>
                </div>
            </div>
        </section>

        <section class="panel-card billing-section mb-4" aria-labelledby="bill-details-heading">
            <div class="panel-header"><div><span class="section-kicker">Invoice</span><h2 id="bill-details-heading">Bill details</h2></div></div>
            <div class="billing-section-body row g-3">
                <div class="col-12 col-md-4">
                    <label for="invoice_date" class="form-label">Invoice date</label>
                    <input id="invoice_date" name="invoice_date" type="date" class="form-control" value="{{ old('invoice_date', today()->format('Y-m-d')) }}" max="{{ today()->format('Y-m-d') }}" required>
                </div>
                <div class="col-12 col-md-8">
                    <label for="notes" class="form-label">Notes <span class="optional-label">Optional</span></label>
                    <input id="notes" name="notes" class="form-control" value="{{ old('notes') }}" maxlength="2000" placeholder="Order note or customer reference">
                </div>
            </div>
        </section>

        <section class="panel-card billing-section mb-4" aria-labelledby="bill-items-heading">
            <div class="panel-header panel-header-wrap">
                <div><span class="section-kicker">Jewellery</span><h2 id="bill-items-heading">Invoice items</h2></div>
                <div class="panel-actions">
                    <select id="itemVoiceLanguage" class="form-select form-select-sm item-voice-language" aria-label="Item description voice language">
                        <option value="gu-IN">Mic: ગુજરાતી</option>
                        <option value="en-IN">Mic: English</option>
                    </select>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-add-item="gold"><x-ui.icon name="plus" /> Gold item</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-add-item="silver"><x-ui.icon name="plus" /> Silver item</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-add-item="platinum"><x-ui.icon name="plus" /> Platinum</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-add-item="other"><x-ui.icon name="plus" /> Other</button>
                </div>
            </div>
            <div class="table-responsive invoice-items-wrap">
                <table class="table invoice-items-table align-middle mb-0">
                    <thead><tr><th class="item-number-col">#</th><th>Description</th><th>Metal / purity</th><th>Qty</th><th>Weight (g)</th><th>Rate / g</th><th>Pricing</th><th>Manual / tag price</th><th class="text-end">Amount</th><th></th></tr></thead>
                    <tbody id="invoiceItems"></tbody>
                </table>
            </div>
        </section>

        <section class="panel-card billing-section mb-4" aria-labelledby="old-gold-heading">
            <div class="panel-header"><div><span class="section-kicker">Exchange</span><h2 id="old-gold-heading">Old gold / silver exchange</h2></div><span class="record-count">Optional</span></div>
            <div class="billing-section-body row g-3">
                <div class="col-md-2"><label class="form-label" for="old_metal">Metal</label><select id="old_metal" name="old_gold_exchange[metal_type]" class="form-select"><option value="gold">Gold</option><option value="silver">Silver</option></select></div>
                <div class="col-md-2"><label class="form-label" for="old_purity">Purity</label><input id="old_purity" name="old_gold_exchange[purity]" class="form-control" value="{{ old('old_gold_exchange.purity','22K/916') }}"></div>
                <div class="col-md-2"><label class="form-label" for="old_gross">Gross weight</label><div class="input-group"><input id="old_gross" name="old_gold_exchange[gross_weight_grams]" type="number" min="0" step=".001" class="form-control" value="{{ old('old_gold_exchange.gross_weight_grams',0) }}"><span class="input-group-text">g</span></div></div>
                <div class="col-md-2"><label class="form-label" for="old_deduction">Deduction</label><div class="input-group"><input id="old_deduction" name="old_gold_exchange[deduction_percent]" type="number" min="0" max="100" step=".01" class="form-control" value="{{ old('old_gold_exchange.deduction_percent',0) }}"><span class="input-group-text">%</span></div></div>
                <div class="col-md-2"><label class="form-label" for="old_rate">Exchange rate/g</label><div class="input-group"><span class="input-group-text">₹</span><input id="old_rate" name="old_gold_exchange[rate_per_gram]" type="number" min="0" step=".01" class="form-control" value="{{ old('old_gold_exchange.rate_per_gram') }}"></div></div>
                <div class="col-md-2"><label class="form-label">Calculated value</label><div class="old-gold-calculation"><strong id="oldGoldValue">₹0.00</strong><small id="oldGoldNet">Net 0.000 g</small></div></div>
                <div class="col-12"><label class="form-label" for="old_notes">Exchange notes</label><input id="old_notes" name="old_gold_exchange[notes]" class="form-control" value="{{ old('old_gold_exchange.notes') }}" placeholder="Old ornament description or reference"></div>
            </div>
        </section>

        <div class="row g-4 mb-4">
            <div class="col-12 col-xl-7">
                <section class="panel-card billing-section h-100" aria-labelledby="charges-heading">
                    <div class="panel-header panel-header-wrap">
                        <div><span class="section-kicker">Optional</span><h2 id="charges-heading">Additional charges</h2></div>
                        <div class="panel-actions">
                            <select id="chargeVoiceLanguage" class="form-select form-select-sm charge-voice-language" aria-label="Custom charge voice language">
                                <option value="gu-IN">Mic: ગુજરાતી</option>
                                <option value="en-IN">Mic: English</option>
                            </select>
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="addHallmark"><x-ui.icon name="plus" /> 916 hallmark</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="addCharge"><x-ui.icon name="plus" /> Custom charge</button>
                        </div>
                    </div>
                    <div class="billing-section-body">
                        <div id="invoiceCharges" class="charge-list"></div>
                        <p id="noChargesMessage" class="empty-inline mb-0">No optional charges added.</p>
                    </div>
                </section>
            </div>

            <div class="col-12 col-xl-5">
                <section class="panel-card invoice-summary" aria-labelledby="summary-heading">
                    <div class="panel-header"><div><span class="section-kicker">Calculation</span><h2 id="summary-heading">Bill summary</h2></div></div>
                    <div class="summary-body">
                        <div class="summary-line"><span>Items subtotal</span><strong id="summarySubtotal">₹0.00</strong></div>
                        <div class="summary-line"><span>Additional charges</span><strong id="summaryCharges">₹0.00</strong></div>
                        <div class="summary-input-line"><label for="discount_total">Discount</label><div class="money-input"><span>₹</span><input id="discount_total" name="discount_total" type="number" min="0" step="0.01" inputmode="decimal" value="{{ old('discount_total', '0.00') }}"></div></div>
                        <div class="summary-input-line"><label for="tax_total">Tax {{ $taxEnabled ? '' : '(disabled)' }}</label><div class="money-input"><span>₹</span><input id="tax_total" name="tax_total" type="number" min="0" step="0.01" inputmode="decimal" value="{{ old('tax_total', '0.00') }}" {{ $taxEnabled ? '' : 'readonly' }}></div></div>
                        <div class="summary-line"><span>Old gold credit</span><strong id="summaryOldGold">-₹0.00</strong></div>
                        <div class="summary-line summary-grand"><span>Grand total</span><strong id="summaryGrand">₹0.00</strong></div>
                        <div class="summary-line"><span>Initial payment</span><strong id="summaryPaid">₹0.00</strong></div>
                        <div class="summary-line"><span>Kasar</span><strong id="summaryKasar">₹0.00</strong></div>
                        <div class="summary-line summary-due"><span>Amount due</span><strong id="summaryDue">₹0.00</strong></div>
                    </div>
                </section>
            </div>
        </div>

        <section class="panel-card billing-section mb-4" aria-labelledby="initial-payment-heading">
            <div class="panel-header"><div><span class="section-kicker">Collection</span><h2 id="initial-payment-heading">Initial payment</h2></div><span class="record-count">Optional</span></div>
            <div class="billing-section-body row g-3">
                <div class="col-12 col-md-3"><label for="initial_amount" class="form-label">Amount received</label><div class="input-group"><span class="input-group-text">₹</span><input id="initial_amount" name="initial_payment[amount]" class="form-control" type="number" min="0" step="0.01" inputmode="decimal" value="{{ old('initial_payment.amount', '0.00') }}"></div></div>
                <div class="col-12 col-md-3"><label for="initial_kasar" class="form-label">Kasar <span class="optional-label">Settlement</span></label><div class="input-group"><span class="input-group-text">₹</span><input id="initial_kasar" name="initial_payment[settlement_adjustment]" class="form-control" type="number" min="0" step="0.01" inputmode="decimal" value="{{ old('initial_payment.settlement_adjustment', '0.00') }}"></div><div class="form-text">Recorded separately from received money.</div></div>
                <div class="col-12 col-md-2"><label for="payment_method" class="form-label">Method</label><select id="payment_method" name="initial_payment[payment_method]" class="form-select"><option value="">Select method</option>@foreach(['cash'=>'Cash','upi'=>'UPI','bank_transfer'=>'Bank transfer','card'=>'Card'] as $value=>$label)<option value="{{ $value }}" @selected(old('initial_payment.payment_method')===$value)>{{ $label }}</option>@endforeach</select></div>
                <div class="col-12 col-md-2"><label for="paid_at" class="form-label">Payment date</label><input id="paid_at" name="initial_payment[paid_at]" type="date" class="form-control" value="{{ old('initial_payment.paid_at', today()->format('Y-m-d')) }}" max="{{ today()->format('Y-m-d') }}"></div>
                <div class="col-12 col-md-2"><label for="transaction_reference" class="form-label">Reference <span class="optional-label">Optional</span></label><input id="transaction_reference" name="initial_payment[transaction_reference]" class="form-control" value="{{ old('initial_payment.transaction_reference') }}" maxlength="255"></div>
            </div>
        </section>

        <div class="billing-submit-bar">
            <div><small>Server-calculated and saved as an issued invoice</small><strong id="submitDue">Due ₹0.00</strong></div>
            <button type="submit" class="btn btn-gold btn-lg px-4" id="saveInvoice"><x-ui.icon name="check" /> Create invoice</button>
        </div>
    </form>

    <template id="invoiceItemTemplate">
        <tr data-item-row>
            <td class="item-number" data-item-number></td>
            <td><input type="hidden" data-field="catalog_item_id"><select class="form-select form-select-sm mb-1" data-catalog-select aria-label="Select catalogue item"><option value="">Custom item</option></select><div class="input-group input-group-sm item-name-group"><input class="form-control" data-field="item_name" placeholder="Speak: gold ring 10 gram rate 7000" required><button type="button" class="btn voice-button" data-item-voice data-smart-item-voice data-voice-input data-voice-language-select="#itemVoiceLanguage" aria-label="Speak item description and details"><x-ui.icon name="mic" /></button></div></td>
            <td><select class="form-select form-select-sm mb-1" data-field="metal_type"><option value="gold">Gold</option><option value="silver">Silver</option><option value="platinum">Platinum</option><option value="other">Other</option></select><select class="form-select form-select-sm" data-field="purity" required></select></td>
            <td><input class="form-control form-control-sm" data-field="quantity" type="number" min="1" value="1" required></td>
            <td><input class="form-control form-control-sm" data-field="weight_grams" type="number" min="0.001" step="0.001" inputmode="decimal" placeholder="0.000"></td>
            <td><input class="form-control form-control-sm" data-field="rate_per_gram" type="number" min="0.01" step="0.01" inputmode="decimal" placeholder="0.00"></td>
            <td><select class="form-select form-select-sm" data-field="pricing_type"><option value="weight">By weight</option><option value="fixed">Manual fixed</option><option value="tag">Tag</option><option value="piece">Per piece</option></select></td>
            <td><input class="form-control form-control-sm" data-field="tag_price" type="number" min="0.01" step="0.01" inputmode="decimal" placeholder="Type to use fixed"></td>
            <td class="text-end item-line-total" data-line-total>₹0.00</td>
            <td><button type="button" class="icon-button item-remove" data-remove-item aria-label="Remove item"><x-ui.icon name="trash" /></button></td>
        </tr>
    </template>

    <template id="invoiceChargeTemplate">
        <div class="charge-row" data-charge-row>
            <div class="input-group charge-name-group">
                <input class="form-control" data-charge-field="charge_name" placeholder="Type or speak charge name" required>
                <button type="button" class="btn voice-button" data-charge-voice data-voice-input data-voice-language-select="#chargeVoiceLanguage" aria-label="Speak custom charge name"><x-ui.icon name="mic" /></button>
            </div>
            <select class="form-select" data-charge-field="charge_type"><option value="other">Other</option><option value="hallmark">Hallmark</option><option value="making">Making</option></select>
            <div class="input-group"><span class="input-group-text">₹</span><input class="form-control" data-charge-field="amount" type="number" min="0.01" step="0.01" inputmode="decimal" placeholder="0.00" required></div>
            <button type="button" class="icon-button" data-remove-charge aria-label="Remove charge"><x-ui.icon name="trash" /></button>
        </div>
    </template>

    <div class="modal fade" id="inlineCustomerModal" tabindex="-1" aria-labelledby="inlineCustomerTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content">
            <form id="inlineCustomerForm">
                <div class="modal-header"><div><span class="section-kicker">Quick add</span><h2 class="modal-title h5" id="inlineCustomerTitle">Create and select customer</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                <div class="modal-body">
                    <div class="alert alert-info d-none" id="inlineCustomerPrompt" role="status"></div>
                    <div class="alert alert-danger d-none" id="inlineCustomerErrors" role="alert"></div>
                    <div class="row g-3">
                        <div class="col-12 col-md-6"><label for="inline_name_en" class="form-label">English name</label><div class="input-group"><input id="inline_name_en" name="name_en" class="form-control"><button type="button" class="btn voice-button" data-voice-input data-voice-target="#inline_name_en" data-voice-lang="en-IN" aria-label="Speak English customer name"><x-ui.icon name="mic" /></button></div></div>
                        <div class="col-12 col-md-6"><label for="inline_name_gu" class="form-label">Gujarati name</label><div class="input-group"><input id="inline_name_gu" name="name_gu" class="form-control" lang="gu"><button type="button" class="btn voice-button" data-voice-input data-voice-target="#inline_name_gu" data-voice-lang="gu-IN" aria-label="Speak Gujarati customer name"><x-ui.icon name="mic" /></button></div></div>
                        <div class="col-12 col-md-6"><label for="inline_mobile" class="form-label">Mobile number</label><input id="inline_mobile" name="mobile" class="form-control" inputmode="tel" required></div>
                        <div class="col-12 col-md-6"><label for="inline_email" class="form-label">Email <span class="optional-label">Optional</span></label><input id="inline_email" name="email" type="email" class="form-control"></div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-gold">Create and select</button></div>
            </form>
        </div></div>
    </div>
@endsection

@push('scripts')
<script>window.billingInitialData = {{ Illuminate\Support\Js::from(['items' => $initialItems, 'charges' => $initialCharges, 'catalogItems' => $catalogItems, 'metalRates' => $metalRates]) }};</script>
@endpush
