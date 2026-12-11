@php($editing = isset($item))
<form method="POST" action="{{ $editing ? route('admin.items.update',$item) : route('admin.items.store') }}" enctype="multipart/form-data" class="catalog-item-form" data-swal-confirm data-swal-action="{{ $editing?'update':'create' }}" data-swal-title="{{ $editing?'Save item changes?':'Create this catalogue item?' }}">
    @csrf @if($editing) @method('PUT') @endif
    <div class="row g-4">
        <div class="col-12 col-xl-8">
            <section class="panel-card billing-section mb-4"><div class="panel-header"><div><span class="section-kicker">Identity</span><h2>Item details</h2></div></div><div class="billing-section-body row g-3">
                <div class="col-12 col-md-6"><label class="form-label" for="name_en">English name</label><div class="input-group"><input id="name_en" name="name_en" class="form-control @error('name_en') is-invalid @enderror" value="{{ old('name_en',$item->name_en??'') }}" maxlength="255"><button type="button" class="btn voice-button" data-voice-input data-voice-target="#name_en" data-voice-lang="en-IN" aria-label="Speak English item name" title="Speak item name"><x-ui.icon name="mic" /></button></div>@error('name_en')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
                <div class="col-12 col-md-6"><label class="form-label" for="name_gu">Gujarati name</label><div class="input-group"><input id="name_gu" name="name_gu" class="form-control @error('name_gu') is-invalid @enderror" value="{{ old('name_gu',$item->name_gu??'') }}" maxlength="255" lang="gu" dir="auto"><button type="button" class="btn voice-button" data-voice-input data-voice-target="#name_gu" data-voice-lang="gu-IN" aria-label="Speak Gujarati item name" title="ગુજરાતી વસ્તુનું નામ બોલો"><x-ui.icon name="mic" /></button></div>@error('name_gu')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
                <div class="col-12 col-md-4"><label class="form-label" for="sku">SKU <span class="optional-label">Auto if blank</span></label><input id="sku" name="sku" class="form-control @error('sku') is-invalid @enderror" value="{{ old('sku',$item->sku??'') }}" maxlength="50">@error('sku')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-12 col-md-4"><label class="form-label" for="category">Category</label><div class="input-group"><input id="category" name="category" class="form-control" value="{{ old('category',$item->category??'') }}" maxlength="100" placeholder="Ring, Chain, Payal..." list="itemCategories"><button type="button" class="btn voice-button" data-voice-input data-voice-target="#category" data-voice-lang="en-IN" aria-label="Speak item category" title="Speak category"><x-ui.icon name="mic" /></button></div><datalist id="itemCategories"><option>Ring</option><option>Chain</option><option>Necklace</option><option>Earrings</option><option>Bangle</option><option>Bracelet</option><option>Payal</option><option>Pendant</option></datalist></div>
                <div class="col-12 col-md-4"><label class="form-label" for="sort_order">Display order</label><input id="sort_order" name="sort_order" type="number" class="form-control" value="{{ old('sort_order',$item->sort_order??0) }}" min="0" max="100000"></div>
                <div class="col-12"><label class="form-label" for="description">Description</label><div class="input-group"><textarea id="description" name="description" class="form-control" rows="3" maxlength="2000">{{ old('description',$item->description??'') }}</textarea><button type="button" class="btn voice-button" data-voice-input data-voice-target="#description" data-voice-lang="en-IN" aria-label="Speak item description" title="Speak description"><x-ui.icon name="mic" /></button></div><div class="form-text">Use the microphone to speak the item details.</div></div>
            </div></section>

            <section class="panel-card billing-section"><div class="panel-header"><div><span class="section-kicker">Billing defaults</span><h2>Metal and pricing</h2></div></div><div class="billing-section-body row g-3">
                <div class="col-12 col-md-4"><label class="form-label" for="metal_type">Metal</label><select id="metal_type" name="metal_type" class="form-select" required>@foreach(['gold'=>'Gold','silver'=>'Silver','platinum'=>'Platinum','other'=>'Other'] as $value=>$label)<option value="{{ $value }}" @selected(old('metal_type',$item->metal_type??'gold')===$value)>{{ $label }}</option>@endforeach</select></div>
                <div class="col-12 col-md-4" id="itemPurityGroup"><label class="form-label" for="default_purity">Default purity</label><input id="default_purity" name="default_purity" class="form-control @error('default_purity') is-invalid @enderror" value="{{ old('default_purity',$item->default_purity??'22K/916') }}" maxlength="50" required>@error('default_purity')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-12 col-md-4"><label class="form-label" for="pricing_type">Pricing method</label><select id="pricing_type" name="pricing_type" class="form-select" required>@foreach(['weight'=>'By weight','fixed'=>'Fixed price','tag'=>'Tag price','piece'=>'Per piece'] as $value=>$label)<option value="{{ $value }}" @selected(old('pricing_type',$item->pricing_type??'weight')===$value)>{{ $label }}</option>@endforeach</select></div>
                <div class="col-12 col-md-6"><label class="form-label" for="default_rate_per_gram">Default rate per gram</label><div class="input-group"><span class="input-group-text">₹</span><input id="default_rate_per_gram" name="default_rate_per_gram" type="number" class="form-control" value="{{ old('default_rate_per_gram',$item->default_rate_per_gram??'') }}" min="0" step="0.01"></div><div class="form-text">Optional; it can always be changed on a bill.</div></div>
                <div class="col-12 col-md-6"><label class="form-label" for="default_price">Default fixed/tag/piece price</label><div class="input-group"><span class="input-group-text">₹</span><input id="default_price" name="default_price" type="number" class="form-control @error('default_price') is-invalid @enderror" value="{{ old('default_price',$item->default_price??'') }}" min="0" step="0.01"></div>@error('default_price')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            </div></section>
        </div>
        <div class="col-12 col-xl-4">
            <section class="panel-card billing-section mb-4"><div class="panel-header"><div><span class="section-kicker">Catalogue image</span><h2>Item photo</h2></div></div><div class="billing-section-body">
                @if($editing && $item->image_path)<img class="catalog-form-preview" src="{{ route('admin.items.preview',$item) }}" alt="{{ $item->display_name }}"><div class="form-check mt-3"><input id="remove_image" name="remove_image" value="1" type="checkbox" class="form-check-input"><label for="remove_image" class="form-check-label">Remove current image</label></div>@else<div class="catalog-form-placeholder"><x-ui.icon name="diamond" /><span>No image selected</span></div>@endif
                <label class="form-label mt-3" for="image">{{ $editing?'Replace image':'Upload image' }}</label><input id="image" name="image" type="file" class="form-control @error('image') is-invalid @enderror" accept="image/jpeg,image/png,image/webp">@error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror<div class="form-text">JPEG, PNG or WebP; maximum 5 MB.</div>
            </div></section>
            <section class="panel-card billing-section"><div class="billing-section-body"><div class="form-check form-switch"><input id="is_active" name="is_active" value="1" type="checkbox" class="form-check-input" @checked(old('is_active',$item->is_active??true))><label for="is_active" class="form-check-label"><strong>Active in billing</strong><small class="d-block text-secondary">Inactive items stay in old invoices but do not appear when creating new bills.</small></label></div></div></section>
        </div>
    </div>
    <div class="form-actions"><a class="btn btn-outline-secondary" href="{{ route('admin.items.index') }}">Cancel</a>@if($editing)<button class="btn btn-outline-danger" type="submit" form="deleteCatalogItem">Delete item</button>@endif<button class="btn btn-gold px-4" type="submit">{{ $editing?'Save changes':'Create item' }}</button></div>
</form>
@if($editing)<form id="deleteCatalogItem" method="POST" action="{{ route('admin.items.destroy',$item) }}" data-swal-confirm data-swal-action="delete" data-swal-title="Remove this item?" data-swal-text="The item will disappear from new bills. Existing invoice snapshots remain unchanged.">@csrf @method('DELETE')</form>@endif
@push('scripts')
<script>
(() => {
    const metal = document.getElementById('metal_type');
    const group = document.getElementById('itemPurityGroup');
    const purity = document.getElementById('default_purity');
    let previousPurity = purity.value || '22K/916';
    const sync = () => {
        const silver = metal.value === 'silver';
        if (silver) {
            if (purity.value !== 'Silver') previousPurity = purity.value || previousPurity;
            purity.value = 'Silver';
        } else if (purity.value === 'Silver') {
            purity.value = previousPurity || (metal.value === 'platinum' ? '950' : '22K/916');
        }
        group.classList.toggle('d-none', silver);
    };
    metal.addEventListener('change', sync);
    sync();
})();
</script>
@endpush
