@extends('layouts.app', ['pageTitle'=>'Record Purchase','breadcrumbs'=>['Dashboard'=>route('admin.dashboard'),'Purchases'=>route('admin.purchases.index'),'Record Purchase'=>null]])

@php
    $selectedVendorRecord = $vendors->firstWhere('id', (int) old('vendor_id', $selectedVendor));
    $purchaseInitialData = [
        'items' => old('items', []),
        'rates' => $latestRates->mapWithKeys(fn ($rate) => [
            $rate->metal_type.'|'.$rate->purity => $rate->purchase_rate_per_gram ?: $rate->sale_rate_per_gram,
        ])->all(),
    ];
@endphp

@section('content')
<x-ui.page-heading title="Record vendor purchase" kicker="Incoming stock" subtitle="Enter metal, item, weight and cost. Stock and vendor balance are created automatically." />

@if($errors->any())
    <div class="alert alert-danger"><strong>Please review the purchase.</strong><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif

<form method="POST" action="{{ route('admin.purchases.store') }}" id="purchaseForm"
      data-vendor-search-url="{{ route('admin.vendors.search') }}"
      data-inline-vendor-url="{{ route('admin.vendors.inline.store') }}"
      data-swal-confirm data-swal-action="create" data-swal-title="Record this purchase?">
    @csrf
    <input type="hidden" name="vendor_id" id="purchase_vendor_id" value="{{ old('vendor_id', $selectedVendorRecord?->id) }}">

    <section class="panel-card billing-section mb-4">
        <div class="panel-header"><div><span class="section-kicker">Supplier</span><h2>Purchase details</h2></div></div>
        <div class="billing-section-body row g-3">
            <div class="col-lg-6">
                <label class="form-label">Vendor</label>
                <div id="selectedVendor" class="selected-customer {{ $selectedVendorRecord ? '' : 'd-none' }}">
                    <span class="selected-customer-icon"><x-ui.icon name="check"/></span>
                    <div><small>Selected vendor</small><strong id="selectedVendorName">{{ $selectedVendorRecord?->name }}</strong><span id="selectedVendorContact">{{ $selectedVendorRecord?->mobile ?: $selectedVendorRecord?->gst_number }}</span></div>
                    <button type="button" class="btn btn-link btn-sm ms-auto" id="changeVendor">Change</button>
                </div>
                <div id="vendorLookup" class="customer-lookup {{ $selectedVendorRecord ? 'd-none' : '' }}">
                    <div class="input-group">
                        <input id="vendor_search" class="form-control" autocomplete="off" placeholder="Search vendor name, mobile or GST">
                        <button type="button" class="btn voice-button" data-voice-input data-voice-target="#vendor_search" data-voice-language-select="#purchaseVoiceLanguage" aria-label="Speak vendor name"><x-ui.icon name="mic"/></button>
                        <button type="button" class="btn btn-outline-secondary" id="openInlineVendor">+ New vendor</button>
                    </div>
                    <div id="vendorResults" class="customer-results payment-customer-results" role="listbox" hidden></div>
                    <div class="form-text">Type or speak the vendor name. If it is not found, the quick-create popup will open.</div>
                </div>
                <div id="vendorFormMessage" class="alert alert-danger mt-2 d-none"></div>
            </div>
            <div class="col-md-3 col-lg-2"><label class="form-label">Purchase date</label><input name="purchase_date" type="date" class="form-control" value="{{ old('purchase_date',today()->format('Y-m-d')) }}" max="{{ today()->format('Y-m-d') }}" required></div>
            <div class="col-md-5 col-lg-3"><label class="form-label">Vendor invoice number</label><input name="vendor_invoice_number" class="form-control" value="{{ old('vendor_invoice_number') }}"></div>
            <div class="col-md-4 col-lg-1"><label class="form-label" for="purchaseVoiceLanguage">Voice</label><select id="purchaseVoiceLanguage" class="form-select"><option value="gu-IN">GU</option><option value="en-IN">EN</option><option value="hi-IN">HI</option></select></div>
        </div>
    </section>

    <section class="panel-card billing-section mb-4">
        <div class="panel-header"><div><span class="section-kicker">Stock items</span><h2>Gold, silver and jewellery received</h2></div><button type="button" class="btn btn-outline-secondary btn-sm" id="addPurchaseItem"><x-ui.icon name="plus"/> Add item</button></div>
        <div class="table-responsive"><table class="table invoice-items-table mb-0"><thead><tr><th>Item</th><th>Metal / purity</th><th>Qty</th><th>Gross g</th><th>Net g</th><th>Rate/g</th><th>Unit price</th><th>Making</th><th>Other</th><th></th></tr></thead><tbody id="purchaseItems"></tbody></table></div>
    </section>

    <section class="panel-card billing-section">
        <div class="billing-section-body row g-3"><div class="col-md-3"><label class="form-label">Other purchase charges</label><input name="charges_total" type="number" min="0" step=".01" class="form-control" value="{{ old('charges_total',0) }}"></div><div class="col-md-3"><label class="form-label">Tax</label><input name="tax_total" type="number" min="0" step=".01" class="form-control" value="{{ old('tax_total',0) }}"></div><div class="col-md-6"><label class="form-label">Notes</label><input name="notes" class="form-control" value="{{ old('notes') }}"></div></div>
    </section>
    <div class="form-actions"><a href="{{ route('admin.purchases.index') }}" class="btn btn-outline-secondary">Cancel</a><button class="btn btn-gold" id="savePurchase">Save purchase & stock</button></div>
</form>

<template id="purchaseItemTemplate">
    <tr data-purchase-item>
        <td><div class="input-group input-group-sm"><input data-field="item_name" class="form-control" placeholder="Item name" required><button type="button" class="btn voice-button" data-purchase-voice data-voice-input data-voice-language-select="#purchaseVoiceLanguage"><x-ui.icon name="mic"/></button></div></td>
        <td><select data-field="metal_type" class="form-select form-select-sm"><option value="gold">Gold</option><option value="silver">Silver</option><option value="platinum">Platinum</option><option value="other">Other</option></select><select data-field="purity" class="form-select form-select-sm mt-1" required></select></td>
        <td><input data-field="quantity" type="number" min="1" value="1" class="form-control form-control-sm" required></td>
        <td><input data-field="gross_weight_grams" type="number" min="0" step=".001" class="form-control form-control-sm"></td>
        <td><input data-field="net_weight_grams" type="number" min="0" step=".001" class="form-control form-control-sm"></td>
        <td><input data-field="rate_per_gram" type="number" min="0" step=".01" class="form-control form-control-sm"></td>
        <td><input data-field="unit_price" type="number" min="0" step=".01" class="form-control form-control-sm"></td>
        <td><input data-field="making_charge" type="number" min="0" step=".01" value="0" class="form-control form-control-sm"></td>
        <td><input data-field="other_charge" type="number" min="0" step=".01" value="0" class="form-control form-control-sm"></td>
        <td><button type="button" class="icon-button" data-remove><x-ui.icon name="trash"/></button></td>
    </tr>
</template>

<div class="modal fade" id="inlineVendorModal" tabindex="-1" aria-labelledby="inlineVendorTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><div><span class="section-kicker">Quick create</span><h2 class="modal-title h5" id="inlineVendorTitle">Add new vendor</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <form id="inlineVendorForm">
            <div class="modal-body">
                <p id="inlineVendorPrompt" class="alert alert-warning d-none"></p>
                <div id="inlineVendorErrors" class="alert alert-danger d-none"></div>
                <div class="row g-3">
                    <div class="col-12"><label class="form-label" for="inline_vendor_name">Vendor name *</label><div class="input-group"><input id="inline_vendor_name" name="name" class="form-control" required><button type="button" class="btn voice-button" data-voice-input data-voice-target="#inline_vendor_name" data-voice-language-select="#purchaseVoiceLanguage"><x-ui.icon name="mic"/></button></div></div>
                    <div class="col-md-6"><label class="form-label" for="inline_vendor_mobile">Mobile</label><input id="inline_vendor_mobile" name="mobile" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label" for="inline_vendor_email">Email</label><input id="inline_vendor_email" name="email" type="email" class="form-control"></div>
                    <div class="col-12"><label class="form-label" for="inline_vendor_gst">GST number</label><input id="inline_vendor_gst" name="gst_number" class="form-control text-uppercase"></div>
                    <div class="col-12"><label class="form-label" for="inline_vendor_address">Address</label><div class="input-group"><textarea id="inline_vendor_address" name="address" class="form-control" rows="2"></textarea><button type="button" class="btn voice-button" data-voice-input data-voice-target="#inline_vendor_address" data-voice-language-select="#purchaseVoiceLanguage"><x-ui.icon name="mic"/></button></div></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-gold">Create & select vendor</button></div>
        </form>
    </div></div>
</div>
@endsection

@push('scripts')
<script>
window.purchaseInitialData = {{ Illuminate\Support\Js::from($purchaseInitialData) }};
</script>
@endpush
