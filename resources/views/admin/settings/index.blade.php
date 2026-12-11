@extends('layouts.app', ['pageTitle' => 'Settings', 'breadcrumbs' => ['Dashboard' => route('admin.dashboard'), 'Settings' => null]])

@section('content')
<x-ui.page-heading title="Business settings" kicker="Configuration" subtitle="Manage store identity, owner details, document numbering and billing behaviour." />

<form method="POST" action="{{ route('admin.settings.update') }}" data-swal-confirm data-swal-action="update" data-swal-title="Save business settings?">
    @csrf @method('PUT')
    <div class="row g-4">
        <div class="col-12 col-xl-7">
            <section class="panel-card billing-section mb-4">
                <div class="panel-header"><div><span class="section-kicker">Store profile</span><h2>Business identity</h2></div></div>
                <div class="billing-section-body row g-3">
                    <div class="col-12 col-md-6"><label for="shop_name_en" class="form-label">English shop name</label><input id="shop_name_en" name="shop_name_en" class="form-control" value="{{ old('shop_name_en', $settings['shop_name_en']) }}" required maxlength="120"></div>
                    <div class="col-12 col-md-6"><label for="shop_name_gu" class="form-label">Gujarati shop name</label><input id="shop_name_gu" name="shop_name_gu" class="form-control" value="{{ old('shop_name_gu', $settings['shop_name_gu']) }}" maxlength="120" lang="gu" dir="auto"></div>
                    <div class="col-12 col-md-6"><label for="owner_name" class="form-label">Owner name</label><input id="owner_name" name="owner_name" class="form-control" value="{{ old('owner_name', $settings['owner_name']) }}" required maxlength="120"></div>
                    <div class="col-12 col-md-6"><label for="owner_mobile" class="form-label">Owner mobile</label><input id="owner_mobile" name="owner_mobile" class="form-control" value="{{ old('owner_mobile', $settings['owner_mobile']) }}" required maxlength="25" inputmode="tel"></div>
                    <div class="col-12"><label for="address" class="form-label">Store address</label><textarea id="address" name="address" class="form-control" rows="3" maxlength="500">{{ old('address', $settings['address']) }}</textarea></div>
                </div>
            </section>

            <section class="panel-card billing-section">
                <div class="panel-header"><div><span class="section-kicker">Documents</span><h2>Numbering and print</h2></div></div>
                <div class="billing-section-body row g-3">
                    <div class="col-12 col-md-6"><label for="invoice_prefix" class="form-label">Invoice prefix</label><input id="invoice_prefix" name="invoice_prefix" class="form-control text-uppercase" value="{{ old('invoice_prefix', $settings['invoice_prefix']) }}" required maxlength="12"><div class="form-text">Used for newly issued bills only.</div></div>
                    <div class="col-12 col-md-6"><label for="receipt_prefix" class="form-label">Receipt prefix</label><input id="receipt_prefix" name="receipt_prefix" class="form-control text-uppercase" value="{{ old('receipt_prefix', $settings['receipt_prefix']) }}" required maxlength="12"><div class="form-text">Used for newly recorded payments only.</div></div>
                    <div class="col-12"><label for="footer_note" class="form-label">Print footer note</label><input id="footer_note" name="footer_note" class="form-control" value="{{ old('footer_note', $settings['footer_note']) }}" maxlength="255"></div>
                </div>
            </section>
        </div>

        <div class="col-12 col-xl-5">
            <section class="panel-card billing-section">
                <div class="panel-header"><div><span class="section-kicker">Billing controls</span><h2>Payment behaviour</h2></div></div>
                <div class="billing-section-body">
                    <div class="form-check form-switch mb-4"><input id="tax_enabled" name="tax_enabled" value="1" type="checkbox" class="form-check-input" @checked(old('tax_enabled', $settings['tax_enabled']))><label for="tax_enabled" class="form-check-label"><strong>Allow invoice tax</strong><small class="d-block text-secondary">When disabled, bills cannot include a tax amount.</small></label></div>
                    <div class="form-check form-switch"><input id="allow_advances" name="allow_advances" value="1" type="checkbox" class="form-check-input" @checked(old('allow_advances', $settings['allow_advances']))><label for="allow_advances" class="form-check-label"><strong>Allow customer advances</strong><small class="d-block text-secondary">Permit a receipt amount that is not fully allocated to invoices.</small></label></div>
                </div>
            </section>
        </div>
    </div>
    <div class="form-actions"><a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">Cancel</a><button class="btn btn-gold px-4" type="submit">Save settings</button></div>
</form>
@endsection
