@extends('layouts.app', ['pageTitle' => 'Customer Dashboard', 'breadcrumbs' => ['Dashboard' => null]])

@section('content')
    <section class="page-intro mb-4" aria-labelledby="customer-dashboard-heading">
        <div><span class="section-kicker">My account</span><h2 id="customer-dashboard-heading">Namaste, {{ $customer->display_name }}</h2><p>Review your invoices, payments, receipts and current balance.</p></div>
        <div class="today-chip"><x-ui.icon name="today" /><span>{{ now()->format('d M Y') }}</span></div>
    </section>

    <section class="stats-grid mb-4" aria-label="Customer account totals">
        <x-ui.stat-card label="My invoices" :value="number_format($totals['invoices'])" icon="invoice" />
        <x-ui.stat-card label="Total billed" :value="'₹'.number_format((float)$totals['billed'],2)" icon="rupee" />
        <x-ui.stat-card label="Payments received" :value="'₹'.number_format((float)$totals['received'],2)" icon="payments" tone="success" />
        <x-ui.stat-card label="Total Kasar" :value="'₹'.number_format((float)$totals['kasar'],2)" icon="rupee" tone="ink" />
        <x-ui.stat-card label="Pending balance" :value="'₹'.number_format((float)$totals['outstanding'],2)" icon="pending" tone="danger" />
        <x-ui.stat-card label="Available advance" :value="'₹'.number_format((float)$totals['advance'],2)" icon="wallet" tone="success" />
    </section>

    <div class="row g-4">
        <div class="col-12 col-xl-7"><section class="panel-card h-100"><div class="panel-header"><div><span class="section-kicker">Billing</span><h2>Recent invoices</h2></div><a class="btn btn-sm btn-outline-secondary" href="{{ route('customer.invoices.index') }}">View all</a></div>
            @if($recentInvoices->isEmpty())<x-ui.empty-state title="No invoices yet" message="Your issued invoices will appear here." />@else<div class="table-responsive"><table class="table app-table align-middle mb-0"><thead><tr><th>Invoice</th><th>Date</th><th class="text-end">Total</th><th class="text-end">Due</th><th>Status</th></tr></thead><tbody>@foreach($recentInvoices as $invoice)@php($paid=(string)($invoice->paid_total??0))@php($kasar=(string)($invoice->settlement_adjustment_total??0))@php($due=bcsub(bcsub((string)$invoice->grand_total,$paid,2),$kasar,2))@php($status=$invoice->paymentStatus($paid,$kasar))<tr><td><a class="table-primary-link" href="{{ route('customer.invoices.show',$invoice) }}">{{ $invoice->invoice_number }}</a></td><td>{{ $invoice->invoice_date->format('d M Y') }}</td><td class="text-end amount-cell">₹{{ number_format((float)$invoice->grand_total,2) }}</td><td class="text-end amount-cell">₹{{ number_format((float)$due,2) }}</td><td><span class="status-badge status-{{ $status }}">{{ ucfirst($status) }}</span></td></tr>@endforeach</tbody></table></div>@endif
        </section></div>
        <div class="col-12 col-xl-5"><section class="panel-card h-100"><div class="panel-header"><div><span class="section-kicker">Receipts</span><h2>Recent payments</h2></div><a class="btn btn-sm btn-outline-secondary" href="{{ route('customer.payments.index') }}">View all</a></div>
            @if($recentPayments->isEmpty())<x-ui.empty-state title="No payments yet" message="Your payment receipts will appear here." />@else<div class="payment-list">@foreach($recentPayments as $payment)<a class="payment-row text-decoration-none" href="{{ route('customer.payments.show',$payment) }}"><span class="payment-method-icon">{{ mb_strtoupper(mb_substr($payment->payment_method,0,1)) }}</span><div class="payment-copy"><strong>{{ $payment->receipt_number }}</strong><small>{{ str($payment->payment_method)->replace('_',' ')->title() }} · {{ ucfirst($payment->status) }}</small></div><div class="payment-amount"><strong>₹{{ number_format((float)$payment->amount,2) }}</strong><small>{{ $payment->paid_at->format('d M Y') }}</small></div></a>@endforeach</div>@endif
        </section></div>
    </div>
@endsection
