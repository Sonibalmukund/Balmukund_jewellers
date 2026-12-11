@extends('layouts.app', [
    'pageTitle' => 'Receipt '.$payment->receipt_number,
    'breadcrumbs' => ['Dashboard' => route('admin.dashboard'), 'Payment History' => route('admin.payments.index'), $payment->receipt_number => null],
])

@php($applied = $payment->appliedAmount())
@php($unapplied = $payment->unappliedAmount())
@php($adjustment = $payment->adjustmentAmount())

@section('content')
    <x-ui.page-heading :title="$payment->receipt_number" kicker="Payment receipt" :subtitle="'Received from '.$payment->customer->display_name.' on '.$payment->paid_at->format('d M Y')">
        <x-slot:actions>
            <a href="{{ route('admin.payments.print',$payment) }}" target="_blank" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2"><x-ui.icon name="print" /> Print</a>
            <a href="{{ route('admin.payments.pdf',$payment) }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2"><x-ui.icon name="download" /> PDF</a>
            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="btn btn-outline-success d-inline-flex align-items-center gap-2"><x-ui.icon name="phone" /> WhatsApp PDF</a>
            <a href="{{ route('admin.payments.create', ['customer'=>$payment->customer_id]) }}" class="btn btn-gold d-inline-flex align-items-center gap-2"><x-ui.icon name="plus" /> New payment</a>
        </x-slot:actions>
    </x-ui.page-heading>

    <div class="receipt-document mb-4">
        <div class="luxury-document-brand">
            <div class="luxury-logo-panel"><img class="document-brand-logo" src="{{ asset('images/balmukund-logo-luxury-web.png') }}" alt="Balmukund Jewellers"></div>
            <div class="luxury-store-title"><h2>Balmukund Jewellers</h2><p>બાલમુકુંદ જ્વેલર્સ</p><small>Trust &nbsp; | &nbsp; Purity &nbsp; | &nbsp; Traditional Elegance</small></div>
            <img class="luxury-header-feather luxury-header-krishna" src="{{ asset('images/lord-krishna-gold-transparent-v1.webp') }}" alt="Lord Krishna playing flute">
        </div>
        <div class="luxury-divider"><span>◆</span></div>
        <div class="luxury-invoice-title"><div><h3>Payment Receipt / ચુકવણીની રસીદ</h3><span><strong>{{ $payment->receipt_number }}</strong><span class="status-badge status-{{ $payment->status }}">{{ ucfirst($payment->status) }}</span></span></div><strong>Date : {{ $payment->paid_at->format('d M Y') }}</strong></div>
        <div class="receipt-hero">
            <div><small>Amount received</small><strong>₹{{ number_format((float)$payment->amount,2) }}</strong></div>
            <div class="receipt-meta"><span><small>Customer</small><strong dir="auto">{{ $payment->customer->display_name }}</strong><em>{{ $payment->customer->mobile }}</em></span><span><small>Method</small><strong>{{ str($payment->payment_method)->replace('_',' ')->title() }}</strong><em>{{ $payment->transaction_reference ?: 'No reference' }}</em></span><span><small>Received by</small><strong>{{ $payment->receiver->name }}</strong><em>{{ $payment->paid_at->format('d M Y, h:i A') }}</em></span></div>
        </div>
        @if($payment->notes)<div class="receipt-note"><small>Notes</small><p>{{ $payment->notes }}</p></div>@endif

        <div class="receipt-allocation-head"><div><span class="section-kicker">Allocation</span><h3>Applied invoices</h3></div><div><span>Applied <strong>₹{{ number_format((float)$applied,2) }}</strong></span><span>Kasar <strong>₹{{ number_format((float)$adjustment,2) }}</strong></span><span>Advance <strong>₹{{ number_format((float)$unapplied,2) }}</strong></span></div></div>
        @if($payment->allocations->isEmpty())
            <x-ui.empty-state title="Payment held as advance" message="No invoice allocation has been added to this receipt yet." />
        @else
            <div class="table-responsive"><table class="table app-table mb-0"><thead><tr><th>Invoice</th><th>Date</th><th class="text-end">Invoice total</th><th class="text-end">Applied from receipt</th><th class="text-end">Kasar</th></tr></thead><tbody>@foreach($payment->allocations as $allocation)<tr><td><a class="table-primary-link" href="{{ route('admin.invoices.show',$allocation->invoice) }}">{{ $allocation->invoice->invoice_number }}</a></td><td>{{ $allocation->invoice->invoice_date->format('d M Y') }}</td><td class="text-end amount-cell">₹{{ number_format((float)$allocation->invoice->grand_total,2) }}</td><td class="text-end amount-cell text-success">₹{{ number_format((float)$allocation->amount,2) }}</td><td class="text-end amount-cell">₹{{ number_format((float)$allocation->settlement_adjustment,2) }}</td></tr>@endforeach</tbody></table></div>
        @endif

        @if($payment->status === 'reversed')
            <div class="reversal-notice"><strong>This receipt is reversed.</strong><span>{{ $payment->reversal_reason ?: 'See the linked reversal record.' }}</span>@if($payment->reversals->isNotEmpty())<a href="{{ route('admin.payments.show',$payment->reversals->first()) }}">View {{ $payment->reversals->first()->receipt_number }}</a>@elseif($payment->reversalOf)<a href="{{ route('admin.payments.show',$payment->reversalOf) }}">Original: {{ $payment->reversalOf->receipt_number }}</a>@endif</div>
        @endif
        <div class="luxury-document-footer"><div><strong>Thank You</strong><span>Payment received with gratitude</span></div><p>Computer-generated receipt · Balmukund Jewellers</p><img src="{{ asset('images/peacock-feather-color-transparent-v3.webp') }}" alt=""></div>
    </div>

    @if($payment->status === 'posted' && bccomp($unapplied,'0',2)>0 && $outstandingInvoices->isNotEmpty())
        <section class="panel-card billing-section mb-4" aria-labelledby="allocate-advance-heading">
            <div class="panel-header"><div><span class="section-kicker">Customer advance</span><h2 id="allocate-advance-heading">Allocate remaining ₹{{ number_format((float)$unapplied,2) }}</h2></div></div>
            <form method="POST" action="{{ route('admin.payments.allocate',$payment) }}" class="billing-section-body" data-swal-confirm data-swal-action="update" data-swal-title="Allocate this advance?" data-swal-text="The selected amount will be applied to the outstanding invoice.">@csrf
                <div class="row g-3 align-items-end"><div class="col-12 col-lg-5"><label class="form-label" for="advance_invoice">Outstanding invoice</label><select id="advance_invoice" name="allocations[0][invoice_id]" class="form-select" required><option value="">Select invoice</option>@foreach($outstandingInvoices as $invoice)@php($due=bcsub(bcsub((string)$invoice->grand_total,(string)($invoice->paid_total??0),2),(string)($invoice->settlement_adjustment_total??0),2))<option value="{{ $invoice->id }}">{{ $invoice->invoice_number }} · Due ₹{{ number_format((float)$due,2) }}</option>@endforeach</select></div><div class="col-12 col-sm-5 col-lg-2"><label class="form-label" for="advance_amount">Apply advance</label><div class="input-group"><span class="input-group-text">₹</span><input id="advance_amount" name="allocations[0][amount]" type="number" class="form-control" min="0" max="{{ $unapplied }}" step="0.01"></div></div><div class="col-12 col-sm-5 col-lg-3"><label class="form-label" for="advance_kasar">Kasar</label><div class="input-group"><span class="input-group-text">₹</span><input id="advance_kasar" name="allocations[0][settlement_adjustment]" type="number" class="form-control" min="0" step="0.01"></div></div><div class="col-12 col-sm-2 col-lg-2"><button class="btn btn-gold w-100" type="submit">Allocate</button></div></div>
            </form>
        </section>
    @endif

    @if($payment->status === 'posted')
        <section class="panel-card reversal-card" aria-labelledby="reverse-payment-heading">
            <div><span class="section-kicker">Correction</span><h2 id="reverse-payment-heading">Reverse payment</h2><p>Use only for an incorrect receipt. Reversal removes its allocations from balances but preserves both ledger records.</p></div>
            <form method="POST" action="{{ route('admin.payments.reverse',$payment) }}" data-swal-confirm data-swal-action="delete" data-swal-title="Reverse this payment?" data-swal-text="This removes its active allocations but keeps an auditable reversal record." data-swal-confirm-text="Yes, reverse payment">@csrf<div class="input-group"><input name="reason" class="form-control" maxlength="255" placeholder="Required reversal reason" required><button class="btn btn-outline-danger" type="submit">Reverse</button></div></form>
        </section>
    @endif
@endsection
