@extends('layouts.app', ['pageTitle'=>'Add Vendor','breadcrumbs'=>['Dashboard'=>route('admin.dashboard'),'Vendors'=>route('admin.vendors.index'),'Add Vendor'=>null]])
@section('content')
<x-ui.page-heading title="Add vendor" kicker="Supplier master" subtitle="Create a supplier profile for gold, silver and jewellery purchases." />
<form method="POST" action="{{ route('admin.vendors.store') }}" class="customer-form panel-card" data-swal-confirm data-swal-action="create" data-swal-title="Create this vendor?">@csrf
<div class="form-section"><div class="form-section-heading"><span class="form-section-number">01</span><div><h3>Vendor details</h3><p>Contact and tax information for the purchase ledger.</p></div></div><div class="row g-3">
<div class="col-md-6"><label class="form-label" for="name">Vendor name</label><div class="input-group"><input id="name" name="name" class="form-control" value="{{ old('name') }}" required><button type="button" class="btn voice-button" data-voice-input data-voice-target="#name" data-voice-language-select="#vendorVoiceLanguage" aria-label="Speak vendor name"><x-ui.icon name="mic"/></button></div></div>
<div class="col-md-6"><label class="form-label" for="mobile">Mobile</label><input id="mobile" name="mobile" class="form-control" value="{{ old('mobile') }}"></div>
<div class="col-md-6"><label class="form-label" for="email">Email</label><input id="email" name="email" type="email" class="form-control" value="{{ old('email') }}"></div>
<div class="col-md-3"><label class="form-label" for="gst_number">GST number</label><input id="gst_number" name="gst_number" class="form-control text-uppercase" value="{{ old('gst_number') }}"></div>
<div class="col-md-3"><label class="form-label" for="vendorVoiceLanguage">Voice language</label><select id="vendorVoiceLanguage" class="form-select"><option value="gu-IN">Gujarati</option><option value="en-IN">English</option><option value="hi-IN">Hindi</option></select></div>
<div class="col-12"><label class="form-label" for="address">Address</label><div class="input-group"><textarea id="address" name="address" class="form-control" rows="3">{{ old('address') }}</textarea><button type="button" class="btn voice-button" data-voice-input data-voice-target="#address" data-voice-language-select="#vendorVoiceLanguage" aria-label="Speak vendor address"><x-ui.icon name="mic"/></button></div></div>
</div></div><div class="form-actions"><a href="{{ route('admin.vendors.index') }}" class="btn btn-outline-secondary">Cancel</a><button class="btn btn-gold">Create vendor</button></div></form>
@endsection
