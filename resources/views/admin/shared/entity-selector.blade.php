@php
    $field = $field ?? null;
    $selectedId = $selectedId ?? null;
    $selectedName = $selectedName ?? null;
    $selectedDetail = $selectedDetail ?? null;
    $redirectTemplate = $redirectTemplate ?? null;
    $required = $required ?? true;
@endphp
@php($searchId = $selectorId.'_search')
@php($languageId = $selectorId.'_language')
<div id="{{ $selectorId }}" class="customer-lookup"
     data-entity-selector data-entity-key="{{ $entity }}" data-search-url="{{ $searchUrl }}"
     data-create-url="{{ $createUrl }}" data-modal="#{{ $modalId }}"
     data-required="{{ $required ? '1' : '0' }}" @if($redirectTemplate) data-redirect-template="{{ $redirectTemplate }}" @endif>
    @if($field)<input type="hidden" name="{{ $field }}" value="{{ $selectedId }}" data-entity-id>@else<input type="hidden" value="{{ $selectedId }}" data-entity-id>@endif
    <div class="selected-customer {{ $selectedId ? '' : 'd-none' }}" data-entity-selected>
        <span class="selected-customer-icon"><x-ui.icon name="check"/></span>
        <div><small>Selected {{ $entity }}</small><strong data-entity-selected-name>{{ $selectedName }}</strong><span data-entity-selected-detail>{{ $selectedDetail }}</span></div>
        <button type="button" class="btn btn-link btn-sm ms-auto" data-entity-change>Change</button>
    </div>
    <div data-entity-lookup class="{{ $selectedId ? 'd-none' : '' }}">
        <label class="form-label" for="{{ $searchId }}">{{ $label }} @if(!$required)<span class="optional-label">Optional</span>@endif</label>
        <div class="customer-search-row">
            <div class="input-group customer-search-group">
                <input id="{{ $searchId }}" class="form-control" data-entity-search autocomplete="off" placeholder="Type or speak {{ $entity }} name...">
                <button type="button" class="btn voice-button" data-voice-input data-voice-target="#{{ $searchId }}" data-voice-language-select="#{{ $languageId }}"><x-ui.icon name="mic"/></button>
                <button type="button" class="btn btn-outline-secondary" data-entity-create><x-ui.icon name="plus"/> New</button>
            </div>
            <select id="{{ $languageId }}" class="form-select voice-language"><option value="gu-IN">Gujarati</option><option value="en-IN">English</option><option value="hi-IN">Hindi</option></select>
        </div>
        <div class="customer-results payment-customer-results" data-entity-results role="listbox" hidden></div>
        <div class="form-text">Search by name or mobile. If not found, the create popup opens automatically.</div>
    </div>
    <div class="alert alert-danger mt-2 d-none" data-entity-error></div>
</div>

<div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div data-entity-inline-form>
        <div class="modal-header"><div><span class="section-kicker">Quick create</span><h2 class="modal-title h5">Create and select {{ $entity }}</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body"><div class="alert alert-info d-none" data-inline-prompt></div><div class="alert alert-danger d-none" data-inline-errors></div><div class="row g-3">
            @if($entity === 'customer')
                <div class="col-md-6"><label class="form-label">English name</label><div class="input-group"><input name="name_en" class="form-control" data-inline-name><button type="button" class="btn voice-button" data-voice-input data-voice-target="#{{ $modalId }} [name='name_en']" data-voice-lang="en-IN"><x-ui.icon name="mic"/></button></div></div>
                <div class="col-md-6"><label class="form-label">Gujarati name</label><div class="input-group"><input name="name_gu" class="form-control"><button type="button" class="btn voice-button" data-voice-input data-voice-target="#{{ $modalId }} [name='name_gu']" data-voice-lang="gu-IN"><x-ui.icon name="mic"/></button></div></div>
                <div class="col-md-6"><label class="form-label">Mobile *</label><input name="mobile" class="form-control" required></div><div class="col-md-6"><label class="form-label">Email <span class="optional-label">Optional</span></label><input name="email" type="email" class="form-control"></div>
            @elseif($entity === 'vendor')
                <div class="col-12"><label class="form-label">Vendor name *</label><div class="input-group"><input name="name" class="form-control" data-inline-name required><button type="button" class="btn voice-button" data-voice-input data-voice-target="#{{ $modalId }} [name='name']" data-voice-language-select="#{{ $languageId }}"><x-ui.icon name="mic"/></button></div></div>
                <div class="col-md-6"><label class="form-label">Mobile <span class="optional-label">Optional</span></label><input name="mobile" class="form-control"></div><div class="col-md-6"><label class="form-label">Email <span class="optional-label">Optional</span></label><input name="email" type="email" class="form-control"></div>
                <div class="col-12"><label class="form-label">GST number <span class="optional-label">Optional</span></label><input name="gst_number" class="form-control"></div><div class="col-12"><label class="form-label">Address <span class="optional-label">Optional</span></label><textarea name="address" class="form-control" rows="2"></textarea></div>
            @else
                <div class="col-12"><label class="form-label">Karigar name *</label><div class="input-group"><input name="name" class="form-control" data-inline-name required><button type="button" class="btn voice-button" data-voice-input data-voice-target="#{{ $modalId }} [name='name']" data-voice-language-select="#{{ $languageId }}"><x-ui.icon name="mic"/></button></div></div>
                <div class="col-md-6"><label class="form-label">Mobile <span class="optional-label">Optional</span></label><input name="mobile" class="form-control"></div><div class="col-md-6"><label class="form-label">Speciality <span class="optional-label">Optional</span></label><input name="speciality" class="form-control"></div>
                <div class="col-12"><label class="form-label">Address <span class="optional-label">Optional</span></label><textarea name="address" class="form-control" rows="2"></textarea></div>
            @endif
        </div></div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="button" class="btn btn-gold" data-inline-submit>Create and select</button></div>
    </div></div></div>
</div>
