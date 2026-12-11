@extends('layouts.app', [
    'pageTitle' => 'Invoice '.$invoice->invoice_number,
    'breadcrumbs' => ['Dashboard' => route('admin.dashboard'), 'Create Bill' => route('admin.invoices.create'), $invoice->invoice_number => null],
])

@php($paidTotal = $invoice->paidTotal())
@php($dueTotal = $invoice->outstanding())
@php($settlementAdjustment = $invoice->settlementAdjustmentTotal())
@php($paymentStatus = $invoice->paymentStatus($paidTotal, $settlementAdjustment))

@section('content')
    <x-ui.page-heading :title="$invoice->invoice_number" kicker="Issued invoice" :subtitle="'Created for '.$invoice->customer->display_name.' on '.$invoice->invoice_date->format('d M Y')">
        <x-slot:actions>
            @if(bccomp($dueTotal, '0', 2) > 0)<a href="{{ route('admin.payments.create', ['customer'=>$invoice->customer_id, 'invoice'=>$invoice->id]) }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2"><x-ui.icon name="payments" /> Collect payment</a>@endif
            <a href="{{ route('admin.invoices.print',$invoice) }}" target="_blank" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2"><x-ui.icon name="print" /> Print</a>
            <a href="{{ route('admin.invoices.pdf',$invoice) }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2"><x-ui.icon name="download" /> PDF</a>
            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="btn btn-outline-success d-inline-flex align-items-center gap-2"><x-ui.icon name="phone" /> WhatsApp PDF</a>
            <a href="{{ route('admin.invoices.create') }}" class="btn btn-gold d-inline-flex align-items-center gap-2"><x-ui.icon name="plus" /> New bill</a>
        </x-slot:actions>
    </x-ui.page-heading>

    <div class="invoice-document luxury-invoice">
        <img class="ornate-corner ornate-corner-tl" src="{{ asset('images/invoice-corner-ornament-gold-v1.webp') }}" alt="">
        <img class="ornate-corner ornate-corner-tr" src="{{ asset('images/invoice-corner-ornament-gold-v1.webp') }}" alt="">
        <img class="ornate-corner ornate-corner-bl" src="{{ asset('images/invoice-corner-ornament-gold-v1.webp') }}" alt="">
        <img class="ornate-corner ornate-corner-br" src="{{ asset('images/invoice-corner-ornament-gold-v1.webp') }}" alt="">
        <div class="luxury-document-brand">
            <div class="luxury-logo-panel"><img class="document-brand-logo" src="{{ asset('images/balmukund-logo-luxury-web.png') }}" alt="Balmukund Jewellers"></div>
            <div class="luxury-store-title"><h2>{{ config('store.name_en') }}</h2><p>{{ config('store.name_gu') }}</p><small>Trust &nbsp; | &nbsp; Purity &nbsp; | &nbsp; Traditional Elegance</small><span class="luxury-store-owner">Owner: {{ config('store.owner_name') }} &nbsp; | &nbsp; Mobile: {{ config('store.owner_mobile') }}</span><span class="luxury-store-mini-divider" aria-hidden="true"></span></div>
            <img class="luxury-header-feather luxury-header-krishna" src="{{ asset('images/lord-krishna-gold-transparent-v1.webp') }}" alt="Lord Krishna playing flute">
        </div>
        <div class="luxury-divider"><span>◆</span></div>
        <div class="luxury-invoice-title">
            <div><h3>Jewellery Invoice / દાગીનાનું બિલ</h3><span><strong>{{ $invoice->invoice_number }}</strong><span class="status-badge status-{{ $paymentStatus }}">{{ ucfirst($paymentStatus) }}</span></span></div>
            <strong>Date : {{ $invoice->invoice_date->format('d M Y') }}</strong>
        </div>
        <div class="invoice-meta-grid luxury-meta-grid">
            <div class="luxury-meta-card"><span class="luxury-meta-icon"><x-ui.icon name="users" /></span><div><small>Customer / ગ્રાહક</small><strong dir="auto">{{ $invoice->customer->display_name }}</strong>@if($invoice->customer->name_gu && $invoice->customer->name_en)<span>{{ $invoice->customer->name_en }}</span>@endif<span>{{ $invoice->customer->mobile }}</span></div></div>
            <div class="luxury-meta-card"><span class="luxury-meta-icon"><x-ui.icon name="receipt" /></span><div><small>Invoice details</small><strong>{{ $invoice->invoice_number }}</strong><span>{{ $invoice->invoice_date->format('d M Y') }}</span></div></div>
            <div class="luxury-meta-card"><span class="luxury-meta-icon"><x-ui.icon name="gallery" /></span><div><small>Address / સરનામું</small><strong dir="auto">{{ $invoice->customer->address_gu ?: ($invoice->customer->address_en ?: 'Not provided') }}</strong>@if($invoice->customer->address_gu && $invoice->customer->address_en)<span>{{ $invoice->customer->address_en }}</span>@endif</div></div>
        </div>

        <div class="table-responsive">
            <table class="table app-table invoice-detail-table mb-0">
                <thead><tr><th>#</th><th>Item / વસ્તુ</th><th>Metal / purity</th><th class="text-center">Qty</th><th class="text-end">Weight</th><th class="text-end">Rate</th><th class="text-end">Amount</th></tr></thead>
                <tbody>@foreach($invoice->items as $item)<tr><td>{{ $loop->iteration }}</td><td><strong class="table-primary-text">{{ $item->item_name }}</strong><small class="d-block">{{ str($item->pricing_type)->title() }}</small></td><td>{{ ucfirst($item->metal_type) }} · {{ $item->purity }}</td><td class="text-center">{{ $item->quantity }}</td><td class="text-end">{{ number_format((float)$item->weight_grams,3) }} g</td><td class="text-end">{{ $item->rate_per_gram ? '₹'.number_format((float)$item->rate_per_gram,2) : '—' }}</td><td class="text-end amount-cell">₹{{ number_format((float)$item->line_total,2) }}</td></tr>@endforeach</tbody>
            </table>
        </div>

        <div class="invoice-bottom-grid">
            <div>
                @if($invoice->charges->isNotEmpty())
                    <h3>Additional charges</h3>
                    @foreach($invoice->charges as $charge)<div class="invoice-charge-line"><span>{{ $charge->charge_name }}</span><strong>₹{{ number_format((float)$charge->amount,2) }}</strong></div>@endforeach
                @endif
                @if($invoice->notes)<div class="invoice-note"><small>Notes</small><p>{{ $invoice->notes }}</p></div>@endif
            </div>
            <div class="invoice-totals">
                <div><span>Subtotal</span><strong>₹{{ number_format((float)$invoice->subtotal,2) }}</strong></div>
                @if(bccomp((string)$invoice->charges_total,'0',2)>0)<div><span>Charges</span><strong>₹{{ number_format((float)$invoice->charges_total,2) }}</strong></div>@endif
                @if(bccomp((string)$invoice->discount_total,'0',2)>0)<div><span>Discount</span><strong>-₹{{ number_format((float)$invoice->discount_total,2) }}</strong></div>@endif
                @if(bccomp((string)$invoice->old_gold_credit,'0',2)>0)<div><span>Old gold exchange</span><strong>-₹{{ number_format((float)$invoice->old_gold_credit,2) }}</strong></div>@endif
                @if(bccomp((string)$invoice->tax_total,'0',2)>0)<div><span>Tax</span><strong>₹{{ number_format((float)$invoice->tax_total,2) }}</strong></div>@endif
                <div class="grand"><span>Grand total</span><strong>₹{{ number_format((float)$invoice->grand_total,2) }}</strong></div>
                <div><span>Paid</span><strong class="text-success">₹{{ number_format((float)$paidTotal,2) }}</strong></div>
                @if(bccomp($settlementAdjustment,'0',2)>0)<div><span>Kasar</span><strong>₹{{ number_format((float)$settlementAdjustment,2) }}</strong></div>@endif
                <div class="due"><span>Due</span><strong>₹{{ number_format((float)$dueTotal,2) }}</strong></div>
            </div>
        </div>

        @if($invoice->oldGoldExchange)
            <div class="invoice-note mx-4 mb-3"><small>Old {{ $invoice->oldGoldExchange->metal_type }} exchange</small><p>{{ number_format((float)$invoice->oldGoldExchange->gross_weight_grams,3) }} g gross · {{ number_format((float)$invoice->oldGoldExchange->net_weight_grams,3) }} g net · {{ number_format((float)$invoice->oldGoldExchange->deduction_percent,2) }}% deduction · Credit ₹{{ number_format((float)$invoice->oldGoldExchange->exchange_value,2) }}</p></div>
        @endif

        @if($invoice->paymentAllocations->isNotEmpty())
            <section class="luxury-payment-activity">
                <div class="luxury-section-title"><span class="luxury-meta-icon"><x-ui.icon name="payments" /></span><h3>Payment activity</h3></div>
                <div class="table-responsive"><table class="table app-table mb-0"><thead><tr><th>Receipt</th><th>Date</th><th>Method</th><th>Status</th><th class="text-end">Received</th><th class="text-end">Kasar</th></tr></thead><tbody>@foreach($invoice->paymentAllocations as $allocation)<tr><td><a class="table-primary-link" href="{{ route('admin.payments.show',$allocation->payment) }}">{{ $allocation->payment->receipt_number }}</a></td><td>{{ $allocation->payment->paid_at->format('d M Y') }}</td><td>{{ str($allocation->payment->payment_method)->replace('_',' ')->title() }}</td><td><span class="status-badge status-{{ $allocation->payment->status }}">{{ ucfirst($allocation->payment->status) }}</span></td><td class="text-end amount-cell">₹{{ number_format((float)$allocation->amount,2) }}</td><td class="text-end amount-cell">₹{{ number_format((float)$allocation->settlement_adjustment,2) }}</td></tr>@endforeach</tbody></table></div>
            </section>
        @endif

        <div class="luxury-document-footer"><div><strong>Thank You</strong><span>For Your Valuable Business</span></div><p>Computer-generated invoice · Balmukund Jewellers</p><img src="{{ asset('images/peacock-feather-color-transparent-v3.webp') }}" alt=""></div>
        <div class="invoice-verification-qr"><canvas data-qr-value="{{ $verificationUrl }}" data-qr-size="104" aria-label="Invoice verification QR code"></canvas><div><strong>Scan to verify</strong><small>Secure Balmukund invoice verification</small></div></div>
    </div>
@endsection
