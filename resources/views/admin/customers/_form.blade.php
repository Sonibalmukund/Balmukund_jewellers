@php($editing = isset($customer))

<form method="POST" action="{{ $editing ? route('admin.customers.update', $customer) : route('admin.customers.store') }}"
      class="customer-form" data-customer-form
      data-swal-confirm data-swal-action="{{ $editing ? 'update' : 'create' }}"
      data-swal-title="{{ $editing ? 'Save customer changes?' : 'Create this customer?' }}"
      data-duplicate-url="{{ route('admin.customers.duplicates') }}"
      data-customer-id="{{ $editing ? $customer->id : '' }}">
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="form-section">
        <div class="form-section-heading">
            <span class="form-section-number">01</span>
            <div><h3>Customer identity</h3><p>Enter at least one name. Gujarati and English are stored independently.</p></div>
        </div>
        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label for="name_en" class="form-label">English name</label>
                <div class="input-group">
                    <input id="name_en" name="name_en" class="form-control @error('name_en') is-invalid @enderror"
                           value="{{ old('name_en', $customer->name_en ?? '') }}" maxlength="255" autocomplete="name">
                    <button type="button" class="btn voice-button" data-voice-input data-voice-target="#name_en" data-voice-lang="en-IN" aria-label="Speak English customer name" title="Speak name"><x-ui.icon name="mic" /></button>
                </div>
                @error('name_en')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 col-md-6">
                <label for="name_gu" class="form-label">Gujarati name <span lang="gu">(ગુજરાતી નામ)</span></label>
                <div class="input-group">
                    <input id="name_gu" name="name_gu" class="form-control @error('name_gu') is-invalid @enderror"
                           value="{{ old('name_gu', $customer->name_gu ?? '') }}" maxlength="255" lang="gu" dir="auto">
                    <button type="button" class="btn voice-button" data-voice-input data-voice-target="#name_gu" data-voice-lang="gu-IN" aria-label="Speak Gujarati customer name" title="ગુજરાતી નામ બોલો"><x-ui.icon name="mic" /></button>
                </div>
                @error('name_gu')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
    </div>

    <div class="form-section">
        <div class="form-section-heading">
            <span class="form-section-number">02</span>
            <div><h3>Contact details</h3><p>The mobile number is normalized and checked for an existing customer.</p></div>
        </div>
        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label for="mobile" class="form-label">Mobile number <span class="required-mark">*</span></label>
                <input id="mobile" name="mobile" type="tel" class="form-control @error('mobile') is-invalid @enderror"
                       value="{{ old('mobile', $customer->mobile ?? '') }}" maxlength="25" required autocomplete="tel"
                       inputmode="tel" aria-describedby="mobileHelp duplicateFeedback">
                @error('mobile')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div id="mobileHelp" class="form-text">Indian 10-digit mobile; spaces and +91 are accepted.</div>
                <div id="duplicateFeedback" class="duplicate-feedback" role="status" aria-live="polite"></div>
            </div>
            <div class="col-12 col-md-6">
                <label for="email" class="form-label">Email address <span class="optional-label">Optional</span></label>
                <input id="email" name="email" type="email" class="form-control @error('email') is-invalid @enderror"
                       value="{{ old('email', $customer->email ?? '') }}" maxlength="255" autocomplete="email">
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
    </div>

    <div class="form-section">
        <div class="form-section-heading">
            <span class="form-section-number">03</span>
            <div><h3>Address</h3><p>Optional bilingual address for invoices and customer records.</p></div>
        </div>
        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label for="address_en" class="form-label">English address</label>
                <textarea id="address_en" name="address_en" rows="4" maxlength="2000" class="form-control @error('address_en') is-invalid @enderror">{{ old('address_en', $customer->address_en ?? '') }}</textarea>
                @error('address_en')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 col-md-6">
                <label for="address_gu" class="form-label">Gujarati address <span lang="gu">(ગુજરાતી સરનામું)</span></label>
                <textarea id="address_gu" name="address_gu" rows="4" maxlength="2000" lang="gu" dir="auto" class="form-control @error('address_gu') is-invalid @enderror">{{ old('address_gu', $customer->address_gu ?? '') }}</textarea>
                @error('address_gu')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
    </div>

    <div class="form-section">
        <div class="form-section-heading">
            <span class="form-section-number">04</span>
            <div><h3>Customer portal access</h3><p>Create login details so this customer can see only their own bills, receipts and gallery.</p></div>
        </div>
        <div class="form-check form-switch mb-3">
            <input id="portal_enabled" name="portal_enabled" value="1" type="checkbox" class="form-check-input"
                   @checked(old('portal_enabled', $editing && $customer->user_id))>
            <label for="portal_enabled" class="form-check-label"><strong>Allow customer login</strong></label>
        </div>
        <div class="row g-3" data-portal-fields>
            <div class="col-12 col-md-6">
                <label for="portal_email" class="form-label">Login email</label>
                <input id="portal_email" name="portal_email" type="email" class="form-control @error('portal_email') is-invalid @enderror"
                       value="{{ old('portal_email', $customer?->user?->email ?? $customer?->email ?? '') }}" maxlength="255" autocomplete="username">
                @error('portal_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 col-md-6">
                <label for="portal_password" class="form-label">{{ $editing && $customer->user_id ? 'New password' : 'Login password' }} <span class="optional-label">{{ $editing && $customer->user_id ? 'Leave blank to keep current' : 'Minimum 8 characters' }}</span></label>
                <div class="input-group">
                    <input id="portal_password" name="portal_password" type="password" class="form-control @error('portal_password') is-invalid @enderror"
                           maxlength="255" autocomplete="new-password">
                    <button type="button" class="btn btn-outline-secondary" data-password-toggle="#portal_password" aria-label="Show password"><x-ui.icon name="eye" /></button>
                </div>
                @error('portal_password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="form-text mt-2">Customer login page: <strong>{{ route('customer.login') }}</strong></div>
    </div>

    <div class="form-actions">
        <a href="{{ $editing ? route('admin.customers.show', $customer) : route('admin.customers.index') }}" class="btn btn-outline-secondary">Cancel</a>
        <button type="submit" class="btn btn-gold px-4">{{ $editing ? 'Save changes' : 'Create customer' }}</button>
    </div>
</form>

@push('scripts')
<script>
    (() => {
        const toggle = document.getElementById('portal_enabled');
        const fields = document.querySelector('[data-portal-fields]');
        if (!toggle || !fields) return;
        const sync = () => {
            fields.classList.toggle('opacity-50', !toggle.checked);
            fields.querySelectorAll('input').forEach((input) => input.disabled = !toggle.checked);
        };
        toggle.addEventListener('change', sync);
        sync();
    })();
</script>
@endpush
