@extends('layouts.app', [
    'pageTitle' => 'Item Master',
    'breadcrumbs' => ['Dashboard' => route('admin.dashboard'), 'Item Master' => null],
])

@section('content')
    <x-ui.page-heading title="Item master" kicker="Jewellery catalogue" subtitle="Create reusable gold, silver, platinum, and custom items for faster billing.">
        <x-slot:actions><a href="{{ route('admin.items.create') }}" class="btn btn-gold d-inline-flex align-items-center gap-2"><x-ui.icon name="plus" /> Add item</a></x-slot:actions>
    </x-ui.page-heading>

    <section class="panel-card" aria-labelledby="item-master-heading">
        <div class="panel-header payment-filter-header">
            <div><span class="section-kicker">Catalogue</span><h2 id="item-master-heading">All jewellery items</h2></div>
            <form method="GET" action="{{ route('admin.items.index') }}" class="item-filters">
                <input class="form-control" name="search" value="{{ $search }}" placeholder="Search item, SKU or category">
                <select class="form-select" name="metal_type"><option value="">All metals</option>@foreach(['gold'=>'Gold','silver'=>'Silver','platinum'=>'Platinum','other'=>'Other'] as $value=>$label)<option value="{{ $value }}" @selected($metalType===$value)>{{ $label }}</option>@endforeach</select>
                <select class="form-select" name="status"><option value="">All statuses</option><option value="active" @selected($status==='active')>Active</option><option value="inactive" @selected($status==='inactive')>Inactive</option></select>
                <button class="btn btn-outline-secondary" type="submit">Filter</button>
                @if($search || $metalType || $status)<a class="btn btn-link" href="{{ route('admin.items.index') }}">Clear</a>@endif
            </form>
        </div>

        @if($items->isEmpty())
            <x-ui.empty-state title="No catalogue items found" message="Add the first jewellery item or change the filters." />
        @else
            <div class="table-responsive"><table class="table app-table item-master-table align-middle mb-0">
                <thead><tr><th>Item</th><th>SKU</th><th>Metal</th><th>Category</th><th>Purity</th><th>Pricing</th><th class="text-center">Bills</th><th>Status</th><th></th></tr></thead>
                <tbody>@foreach($items as $item)<tr>
                    <td><div class="catalog-item-cell">@if($item->image_path)<img src="{{ route('admin.items.preview',$item) }}" alt="">@else<span><x-ui.icon name="diamond" /></span>@endif<div><strong dir="auto">{{ $item->display_name }}</strong>@if($item->name_gu && $item->name_en)<small>{{ $item->name_en }}</small>@endif</div></div></td>
                    <td><code>{{ $item->sku }}</code></td><td><span class="metal-chip metal-{{ $item->metal_type }}">{{ ucfirst($item->metal_type) }}</span></td><td>{{ $item->category ?: '—' }}</td><td>{{ $item->default_purity }}</td><td>{{ str($item->pricing_type)->title() }}@if($item->pricing_type==='weight' && $item->default_rate_per_gram)<small class="d-block">₹{{ number_format((float)$item->default_rate_per_gram,2) }}/g</small>@elseif($item->default_price)<small class="d-block">₹{{ number_format((float)$item->default_price,2) }}</small>@endif</td><td class="text-center">{{ $item->invoice_items_count }}</td><td><span class="status-badge status-{{ $item->is_active?'paid':'reversed' }}">{{ $item->is_active?'Active':'Inactive' }}</span></td>
                    <td><div class="table-actions justify-content-end"><a href="{{ route('admin.items.edit',$item) }}" class="icon-button" title="Edit item" aria-label="Edit {{ $item->display_name }}"><x-ui.icon name="edit" /></a></div></td>
                </tr>@endforeach</tbody>
            </table></div>
            @if($items->hasPages())<div class="panel-pagination">{{ $items->links() }}</div>@endif
        @endif
    </section>
@endsection
