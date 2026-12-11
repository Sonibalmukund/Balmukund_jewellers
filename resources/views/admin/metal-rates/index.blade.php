@extends('layouts.app', ['pageTitle'=>'Daily Metal Rates','breadcrumbs'=>['Dashboard'=>route('admin.dashboard'),'Daily Metal Rates'=>null]])
@section('content')
<x-ui.page-heading title="Daily metal rates" kicker="Gold & silver" subtitle="Set sale and purchase rates once; billing and purchases can reuse them automatically." />
<section class="panel-card billing-section mb-4"><div class="panel-header"><div><span class="section-kicker">Today’s rate</span><h2>Add or update rate</h2></div></div><form method="POST" action="{{ route('admin.metal-rates.store') }}" class="billing-section-body row g-3" data-swal-confirm data-swal-action="update" data-swal-title="Save this metal rate?">@csrf<div class="col-md-2"><label class="form-label">Date</label><input name="effective_date" type="date" value="{{ old('effective_date',today()->format('Y-m-d')) }}" max="{{ today()->format('Y-m-d') }}" class="form-control" required></div><div class="col-md-2"><label class="form-label" for="rateMetal">Metal</label><select id="rateMetal" name="metal_type" class="form-select"><option value="gold">Gold</option><option value="silver">Silver</option><option value="platinum">Platinum</option></select></div><div class="col-md-2"><label class="form-label" for="ratePurity">Purity</label><select id="ratePurity" name="purity" class="form-select" required></select></div><div class="col-md-2"><label class="form-label">Sale ₹/g</label><input name="sale_rate_per_gram" type="number" min=".01" step=".01" class="form-control" required></div><div class="col-md-2"><label class="form-label">Purchase ₹/g</label><input name="purchase_rate_per_gram" type="number" min=".01" step=".01" class="form-control"></div><div class="col-md-2 d-flex align-items-end"><button class="btn btn-gold w-100">Save rate</button></div></form></section>
<section class="panel-card"><div class="panel-header"><div><span class="section-kicker">History</span><h2>Rate register</h2></div></div>@if($rates->isEmpty())<x-ui.empty-state title="No rates saved" message="Add today’s gold or silver rate."/>@else<div class="table-responsive"><table class="table app-table mb-0"><thead><tr><th>Date</th><th>Metal</th><th>Purity</th><th class="text-end">Sale rate/g</th><th class="text-end">Purchase rate/g</th></tr></thead><tbody>@foreach($rates as $rate)<tr><td>{{ $rate->effective_date->format('d M Y') }}</td><td><span class="metal-chip metal-{{ $rate->metal_type }}">{{ ucfirst($rate->metal_type) }}</span></td><td>{{ $rate->purity }}</td><td class="text-end amount-cell">₹{{ number_format((float)$rate->sale_rate_per_gram,2) }}</td><td class="text-end amount-cell">{{ $rate->purchase_rate_per_gram?'₹'.number_format((float)$rate->purchase_rate_per_gram,2):'—' }}</td></tr>@endforeach</tbody></table></div><div class="panel-pagination">{{ $rates->links() }}</div>@endif</section>
@endsection
@push('scripts')
<script>
(() => {
    const metal = document.getElementById('rateMetal');
    const purity = document.getElementById('ratePurity');
    const options = { gold: ['24K/999', '22K/916', '20K', '18K/750'], silver: ['Silver'], platinum: ['950', '900'] };
    const selectedMetal = @json(old('metal_type', 'gold'));
    const selectedPurity = @json(old('purity', '22K/916'));
    const fill = (selected = '') => {
        purity.replaceChildren(...(options[metal.value] || []).map((value) => {
            const option = document.createElement('option');
            option.value = value;
            option.textContent = value;
            option.selected = value === selected;
            return option;
        }));
    };
    metal.value = selectedMetal;
    fill(selectedMetal === 'silver' ? 'Silver' : selectedPurity);
    metal.addEventListener('change', () => fill(metal.value === 'silver' ? 'Silver' : ''));
})();
</script>
@endpush
