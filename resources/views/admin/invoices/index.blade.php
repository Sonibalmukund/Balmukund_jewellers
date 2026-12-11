@extends('layouts.app', [
    'pageTitle' => 'Past Bills',
    'breadcrumbs' => ['Dashboard' => route('admin.dashboard'), 'Past Bills' => null],
])

@section('content')
    <x-ui.page-heading title="Past bills" kicker="Invoice archive" subtitle="Search every issued invoice and open, print, or download its saved billing snapshot.">
        <x-slot:actions><a href="{{ route('admin.invoices.create') }}" class="btn btn-gold d-inline-flex align-items-center gap-2"><x-ui.icon name="plus" /> Create bill</a></x-slot:actions>
    </x-ui.page-heading>

    <section class="panel-card" aria-labelledby="past-bills-heading">
        <div class="panel-header payment-filter-header">
            <div><span class="section-kicker">Issued invoices</span><h2 id="past-bills-heading">Billing history</h2></div>
            <form method="GET" action="{{ route('admin.invoices.index') }}" class="invoice-filters">
                <input class="form-control" name="search" value="{{ $search }}" placeholder="Invoice, customer, or mobile">
                <select class="form-select" name="payment_status"><option value="">All payment statuses</option><option value="unpaid" @selected($paymentStatus==='unpaid')>Unpaid</option><option value="partial" @selected($paymentStatus==='partial')>Partial</option><option value="paid" @selected($paymentStatus==='paid')>Paid</option></select>
                <input class="form-control" type="date" name="date_from" value="{{ $dateFrom }}" aria-label="Invoice date from">
                <input class="form-control" type="date" name="date_to" value="{{ $dateTo }}" aria-label="Invoice date to">
                <button class="btn btn-outline-secondary" type="submit">Filter</button>
                @if($search || $paymentStatus || $dateFrom || $dateTo)<a class="btn btn-link" href="{{ route('admin.invoices.index') }}">Clear</a>@endif
            </form>
        </div>

        @if($invoices->isEmpty())
            <x-ui.empty-state title="No invoices found" message="Try changing the search or date filters." />
        @else
            <div class="table-responsive"><table class="table app-table past-bills-table align-middle mb-0">
                <thead><tr><th>Invoice</th><th>Customer</th><th>Date</th><th class="text-end">Total</th><th class="text-end">Paid</th><th class="text-end">Kasar</th><th class="text-end">Due</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>@foreach($invoices as $invoice)
                    @php($paid=(string)($invoice->paid_total??0))
                    @php($kasar=(string)($invoice->settlement_adjustment_total??0))
                    @php($due=bcsub(bcsub((string)$invoice->grand_total,$paid,2),$kasar,2))
                    @php($status=$invoice->paymentStatus($paid,$kasar))
                    <tr><td><a class="table-primary-link" href="{{ route('admin.invoices.show',$invoice) }}">{{ $invoice->invoice_number }}</a></td><td><strong class="d-block table-primary-text" dir="auto">{{ $invoice->customer->display_name }}</strong><small>{{ $invoice->customer->mobile }}</small></td><td>{{ $invoice->invoice_date->format('d M Y') }}</td><td class="text-end amount-cell">₹{{ number_format((float)$invoice->grand_total,2) }}</td><td class="text-end amount-cell text-success">₹{{ number_format((float)$paid,2) }}</td><td class="text-end amount-cell">₹{{ number_format((float)$kasar,2) }}</td><td class="text-end amount-cell {{ bccomp($due,'0',2)>0?'text-danger':'text-success' }}">₹{{ number_format((float)$due,2) }}</td><td><span class="status-badge status-{{ $status }}">{{ ucfirst($status) }}</span></td><td><div class="table-actions justify-content-end"><a class="icon-button" href="{{ route('admin.invoices.show',$invoice) }}" title="View invoice"><x-ui.icon name="eye" /></a><a class="icon-button" href="{{ route('admin.invoices.print',$invoice) }}" title="Print invoice" target="_blank"><x-ui.icon name="print" /></a><a class="icon-button" href="{{ route('admin.invoices.pdf',$invoice) }}" title="Download PDF"><x-ui.icon name="download" /></a></div></td></tr>
                @endforeach</tbody>
            </table></div>
            @if($invoices->hasPages())<div class="panel-pagination">{{ $invoices->links() }}</div>@endif
        @endif
    </section>
@endsection
