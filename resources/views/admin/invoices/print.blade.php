@extends('layouts.print', [
    'documentTitle' => 'Invoice '.$invoice->invoice_number,
    'backUrl' => $backUrl ?? route('admin.invoices.show', $invoice),
    'pdfUrl' => $pdfUrl ?? route('admin.invoices.pdf', $invoice),
])

@php($paidTotal=$invoice->paidTotal())
@php($kasarTotal=$invoice->settlementAdjustmentTotal())
@php($dueTotal=$invoice->outstanding())
@php($paymentStatus=$invoice->paymentStatus($paidTotal,$kasarTotal))

@section('document')
<main class="document one-page-document invoice-print-document">
    @foreach(['tl','tr','bl','br'] as $corner)<img class="print-corner print-corner-{{ $corner }}" src="{{ $isPdf ? 'data:image/png;base64,'.($pdfCornerData ?? '') : asset('images/invoice-corner-ornament-gold-v1.webp') }}" alt="">@endforeach
    <header class="doc-head"><table class="doc-head-table"><tbody><tr><td class="doc-logo-cell"><img class="print-brand-logo" src="{{ $isPdf ? 'data:image/png;base64,'.($pdfLogoData ?? '') : asset('images/balmukund-logo-luxury-web.png') }}" alt="{{ config('store.name_en') }}"></td><td class="doc-brand-center"><h1>{{ config('store.name_en') }}</h1><p>{{ config('store.name_gu') }}</p><small>Trust &nbsp; | &nbsp; Purity &nbsp; | &nbsp; Timeless Elegance</small><span class="doc-owner">Owner: {{ config('store.owner_name') }} &nbsp; | &nbsp; Mobile: {{ config('store.owner_mobile') }}</span><span class="doc-mini-divider" aria-hidden="true"></span></td><td class="doc-feather-cell"><img src="{{ $isPdf ? 'data:image/png;base64,'.($pdfKrishnaData ?? '') : asset('images/lord-krishna-gold-transparent-v1.webp') }}" alt="Lord Krishna playing flute"></td></tr></tbody></table></header>
    <div class="ornament-line" aria-hidden="true"><span></span><span></span><span></span></div>
    <div class="print-document-title"><div><h2>Jewellery Invoice / દાગીનાનું બિલ</h2><span><strong>{{ $invoice->invoice_number }}</strong><span class="status">{{ ucfirst($paymentStatus) }}</span></span></div><strong>Date : {{ $invoice->invoice_date->format('d M Y') }}</strong></div>
    <table class="meta"><tr><td class="meta-box"><span class="label"><span class="print-meta-icon"><img src="{{ $isPdf ? 'data:image/svg+xml;base64,'.($pdfCustomerIconData ?? '') : asset('images/print-icon-customer.svg') }}" alt=""></span>Customer / ગ્રાહક</span><strong dir="auto">{{ $invoice->customer->name_gu ?: $invoice->customer->name_en }}</strong>@if($invoice->customer->name_gu && $invoice->customer->name_en)<span>{{ $invoice->customer->name_en }}</span>@endif<span>{{ $invoice->customer->mobile }}</span></td><td class="meta-box"><span class="label"><span class="print-meta-icon"><img src="{{ $isPdf ? 'data:image/svg+xml;base64,'.($pdfInvoiceIconData ?? '') : asset('images/print-icon-invoice.svg') }}" alt=""></span>Invoice details</span><strong>{{ $invoice->invoice_number }}</strong><span>{{ $invoice->invoice_date->format('d M Y') }}</span></td><td class="meta-box"><span class="label"><span class="print-meta-icon"><img src="{{ $isPdf ? 'data:image/svg+xml;base64,'.($pdfLocationIconData ?? '') : asset('images/print-icon-location.svg') }}" alt=""></span>Address / સરનામું</span><strong dir="auto">{{ $invoice->customer->address_gu ?: ($invoice->customer->address_en ?: 'Not provided') }}</strong>@if($invoice->customer->address_gu && $invoice->customer->address_en)<span>{{ $invoice->customer->address_en }}</span>@endif</td></tr></table>
    <div class="table-scroll"><table><thead><tr><th>#</th><th>Item / વસ્તુ</th><th>Metal</th><th class="center">Qty</th><th class="num">Weight</th><th class="num">Rate</th><th class="num">Amount</th></tr></thead><tbody>@foreach($invoice->items as $item)<tr><td>{{ $loop->iteration }}</td><td dir="auto"><strong>{{ $item->item_name }}</strong><div class="muted">{{ str($item->pricing_type)->replace('_',' ')->title() }}</div></td><td>{{ ucfirst($item->metal_type) }} · {{ $item->purity }}</td><td class="center">{{ $item->quantity }}</td><td class="num">{{ number_format((float)$item->weight_grams,3) }} g</td><td class="num">{{ $item->rate_per_gram ? '₹'.number_format((float)$item->rate_per_gram,2) : '-' }}</td><td class="num"><strong>₹{{ number_format((float)$item->line_total,2) }}</strong></td></tr>@endforeach</tbody></table></div>
    <table class="totals-wrap"><tr>
        <td>
            @if($invoice->charges->isNotEmpty())
                <div class="section"><h3>Additional charges</h3>@foreach($invoice->charges as $charge)<div>{{ $charge->charge_name }}: <strong>₹{{ number_format((float)$charge->amount,2) }}</strong></div>@endforeach</div>
            @endif
            @if($invoice->notes)<div class="notes section"><span class="label">Notes</span><p>{{ $invoice->notes }}</p></div>@endif
        </td>
        <td class="totals">
            <div><span>Subtotal</span><strong>₹{{ number_format((float)$invoice->subtotal,2) }}</strong></div>
            @if(bccomp((string)$invoice->charges_total,'0',2)>0)<div><span>Charges</span><strong>₹{{ number_format((float)$invoice->charges_total,2) }}</strong></div>@endif
            @if(bccomp((string)$invoice->discount_total,'0',2)>0)<div><span>Discount</span><strong>-₹{{ number_format((float)$invoice->discount_total,2) }}</strong></div>@endif
            @if(bccomp((string)$invoice->old_gold_credit,'0',2)>0)<div><span>Old gold exchange</span><strong>-₹{{ number_format((float)$invoice->old_gold_credit,2) }}</strong></div>@endif
            @if(bccomp((string)$invoice->tax_total,'0',2)>0)<div><span>Tax</span><strong>₹{{ number_format((float)$invoice->tax_total,2) }}</strong></div>@endif
            <div class="grand"><span>Grand total</span><strong>₹{{ number_format((float)$invoice->grand_total,2) }}</strong></div><div><span>Paid</span><strong>₹{{ number_format((float)$paidTotal,2) }}</strong></div><div><span>Kasar</span><strong>₹{{ number_format((float)$kasarTotal,2) }}</strong></div><div class="due"><span>Balance due</span><strong>₹{{ number_format((float)$dueTotal,2) }}</strong></div>
        </td>
    </tr></table>
    @if($invoice->paymentAllocations->isNotEmpty())<section class="section payment-section"><h3>Payment activity</h3><table><thead><tr><th>Receipt</th><th>Date</th><th>Method</th><th>Status</th><th class="num">Received</th><th class="num">Kasar</th></tr></thead><tbody>@foreach($invoice->paymentAllocations as $allocation)<tr><td>{{ $allocation->payment->receipt_number }}</td><td>{{ $allocation->payment->paid_at->format('d M Y') }}</td><td>{{ str($allocation->payment->payment_method)->replace('_',' ')->title() }}</td><td>{{ ucfirst($allocation->payment->status) }}</td><td class="num">₹{{ number_format((float)$allocation->amount,2) }}</td><td class="num">₹{{ number_format((float)$allocation->settlement_adjustment,2) }}</td></tr>@endforeach</tbody></table></section>@endif
    <div class="print-footer-block"><div class="ornament-line" aria-hidden="true"><span></span><span></span><span></span></div><div class="thank-you"><div class="thank-you-script">Thank You<small>For your valuable business</small></div><div class="thank-you-copy">Computer-generated invoice · Balmukund Jewellers</div><div class="thank-you-feather"><img src="{{ $isPdf ? 'data:image/png;base64,'.($pdfFeatherData ?? '') : asset('images/peacock-feather-color-transparent-v3.webp') }}" alt=""></div></div></div>
    <footer class="footer-note">{{ config('store.footer_note') }}</footer>
</main>
@endsection
