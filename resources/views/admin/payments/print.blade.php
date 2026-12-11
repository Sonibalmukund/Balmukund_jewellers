@extends('layouts.print', [
    'documentTitle' => 'Receipt '.$payment->receipt_number,
    'backUrl' => $backUrl ?? route('admin.payments.show', $payment),
    'pdfUrl' => $pdfUrl ?? route('admin.payments.pdf', $payment),
])

@php($applied=$payment->appliedAmount())
@php($kasar=$payment->adjustmentAmount())
@php($advance=$payment->unappliedAmount())

@section('document')
<main class="document one-page-document receipt-document">
    @foreach(['tl','tr','bl','br'] as $corner)<img class="print-corner print-corner-{{ $corner }}" src="{{ $isPdf ? 'data:image/png;base64,'.($pdfCornerData ?? '') : asset('images/invoice-corner-ornament-gold-v1.webp') }}" alt="">@endforeach
    <header class="doc-head"><table class="doc-head-table"><tbody><tr><td class="doc-logo-cell"><img class="print-brand-logo" src="{{ $isPdf ? 'data:image/png;base64,'.($pdfLogoData ?? '') : asset('images/balmukund-logo-luxury-web.png') }}" alt="{{ config('store.name_en') }}"></td><td class="doc-brand-center"><h1>{{ config('store.name_en') }}</h1><p>{{ config('store.name_gu') }}</p><small>Trust &nbsp; | &nbsp; Purity &nbsp; | &nbsp; Timeless Elegance</small><span class="doc-owner">Owner: {{ config('store.owner_name') }} &nbsp; | &nbsp; Mobile: {{ config('store.owner_mobile') }}</span></td><td class="doc-feather-cell"><img src="{{ $isPdf ? 'data:image/png;base64,'.($pdfKrishnaData ?? '') : asset('images/lord-krishna-gold-transparent-v1.webp') }}" alt="Lord Krishna playing flute"></td></tr></tbody></table></header>
    <div class="ornament-line" aria-hidden="true"><span></span><span></span><span></span></div>
    <div class="print-document-title"><div><h2>Payment Receipt / ચુકવણીની રસીદ</h2><span><strong>{{ $payment->receipt_number }}</strong><span class="status {{ $payment->status==='reversed'?'status-reversed':'' }}">{{ ucfirst($payment->status) }}</span></span></div><strong>Date : {{ $payment->paid_at->format('d M Y') }}</strong></div>
    <table class="meta"><tr><td class="meta-box"><span class="label">Customer / ગ્રાહક</span><strong dir="auto">{{ $payment->customer->name_gu ?: $payment->customer->name_en }}</strong>@if($payment->customer->name_gu && $payment->customer->name_en)<span>{{ $payment->customer->name_en }}</span>@endif<span>{{ $payment->customer->mobile }}</span></td><td class="meta-box"><span class="label">Amount received</span><strong style="font-size:18px">₹{{ number_format((float)$payment->amount,2) }}</strong><span>{{ str($payment->payment_method)->replace('_',' ')->title() }}</span></td><td class="meta-box"><span class="label">Receipt details</span><strong>{{ $payment->paid_at->format('d M Y, h:i A') }}</strong><span>{{ $payment->transaction_reference ?: 'No transaction reference' }}</span><span>Received by {{ $payment->receiver->name }}</span></td></tr></table>
    <section class="section"><h3>Invoice allocation</h3>@if($payment->allocations->isEmpty())<div class="notes">This payment is held as customer advance.</div>@else<div class="table-scroll"><table><thead><tr><th>Invoice</th><th>Date</th><th class="num">Invoice total</th><th class="num">Payment applied</th><th class="num">Kasar</th></tr></thead><tbody>@foreach($payment->allocations as $allocation)<tr><td>{{ $allocation->invoice->invoice_number }}</td><td>{{ $allocation->invoice->invoice_date->format('d M Y') }}</td><td class="num">₹{{ number_format((float)$allocation->invoice->grand_total,2) }}</td><td class="num">₹{{ number_format((float)$allocation->amount,2) }}</td><td class="num">₹{{ number_format((float)$allocation->settlement_adjustment,2) }}</td></tr>@endforeach</tbody></table></div>@endif</section>
    <table class="totals-wrap"><tr>
        <td>
            @if($payment->notes)<div class="notes"><span class="label">Notes</span><p>{{ $payment->notes }}</p></div>@endif
            @if($payment->status==='reversed')<div class="notes section"><span class="label">Reversal</span><p>{{ $payment->reversal_reason }}</p></div>@endif
        </td>
        <td class="totals"><div class="grand"><span>Amount received</span><strong>₹{{ number_format((float)$payment->amount,2) }}</strong></div><div><span>Applied</span><strong>₹{{ number_format((float)$applied,2) }}</strong></div><div><span>Kasar</span><strong>₹{{ number_format((float)$kasar,2) }}</strong></div><div class="due"><span>Unapplied advance</span><strong>₹{{ number_format((float)$advance,2) }}</strong></div></td>
    </tr></table>
    <div class="print-footer-block"><div class="ornament-line" aria-hidden="true"><span></span><span></span><span></span></div><div class="thank-you"><div class="thank-you-script">Thank You<small>Payment received with gratitude</small></div><div class="thank-you-copy">Computer-generated receipt · Balmukund Jewellers</div><div class="thank-you-feather"><img src="{{ $isPdf ? 'data:image/png;base64,'.($pdfFeatherData ?? '') : asset('images/peacock-feather-color-transparent-v3.webp') }}" alt=""></div></div></div>
    <footer class="footer-note">{{ config('store.footer_note') }}</footer>
</main>
@endsection
