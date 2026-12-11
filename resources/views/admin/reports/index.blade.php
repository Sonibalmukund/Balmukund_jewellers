@extends('layouts.app', ['pageTitle' => 'Reports', 'breadcrumbs' => ['Dashboard' => route('admin.dashboard'), 'Reports' => null]])

@section('content')
<x-ui.page-heading title="Business reports" kicker="Analytics" subtitle="Review sales, collections, Kasar, pending balances and metal performance for any date range." />

<section class="panel-card billing-section mb-4" aria-labelledby="report-filter-heading">
    <div class="panel-header"><div><span class="section-kicker">Date range</span><h2 id="report-filter-heading">Filter report</h2></div></div>
    <div class="billing-section-body">
        <form method="GET" action="{{ route('admin.reports.index') }}" class="row g-3 align-items-end">
            <div class="col-12 col-md-4"><label for="from" class="form-label">From</label><input id="from" name="from" type="date" class="form-control" value="{{ $from->format('Y-m-d') }}" required></div>
            <div class="col-12 col-md-4"><label for="to" class="form-label">To</label><input id="to" name="to" type="date" class="form-control" value="{{ $to->format('Y-m-d') }}" required></div>
            <div class="col-12 col-md-4 d-flex gap-2"><button class="btn btn-gold flex-grow-1" type="submit">Apply dates</button><a class="btn btn-outline-secondary" href="{{ route('admin.reports.index') }}">Reset</a></div>
        </form>
    </div>
</section>

<section class="stats-grid mb-4" aria-label="Report totals">
    <x-ui.stat-card label="Sales" :value="'₹'.number_format($sales, 2)" icon="invoice" />
    <x-ui.stat-card label="Collections" :value="'₹'.number_format($collections, 2)" icon="payments" tone="success" />
    <x-ui.stat-card label="Kasar" :value="'₹'.number_format($kasar, 2)" icon="rupee" tone="ink" />
    <x-ui.stat-card label="Pending from bills" :value="'₹'.number_format($outstanding, 2)" icon="pending" tone="danger" />
    <x-ui.stat-card label="Invoices" :value="number_format($invoices->count())" icon="receipt" />
    <x-ui.stat-card label="Receipts" :value="number_format($payments->count())" icon="wallet" tone="success" />
    <x-ui.stat-card label="Cost of sold stock" :value="'₹'.number_format($costOfGoods, 2)" icon="diamond" tone="ink" />
    <x-ui.stat-card label="Gross earning" :value="'₹'.number_format($grossProfit, 2)" icon="chart" tone="success" />
    <x-ui.stat-card label="Vendor purchases" :value="'₹'.number_format($purchasesTotal, 2)" icon="invoice" />
    <x-ui.stat-card label="Paid to vendors" :value="'₹'.number_format($vendorPaid, 2)" icon="payments" />
    <x-ui.stat-card label="Vendor outstanding" :value="'₹'.number_format($vendorOutstanding, 2)" icon="pending" tone="danger" />
    <x-ui.stat-card label="Stock cost value" :value="'₹'.number_format($inventoryValue, 2)" icon="diamond" tone="ink" />
</section>

<section class="panel-card billing-section mb-4" aria-labelledby="exports-heading">
    <div class="panel-header"><div><span class="section-kicker">Spreadsheet ready</span><h2 id="exports-heading">CSV exports</h2></div></div>
    <div class="billing-section-body d-flex flex-wrap gap-2">
        @foreach(['invoices' => 'Export invoices', 'payments' => 'Export payments', 'outstanding' => 'Export pending balances'] as $type => $label)
            <a class="btn btn-outline-secondary d-inline-flex align-items-center gap-2" href="{{ route('admin.reports.export', ['type' => $type, 'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]) }}"><x-ui.icon name="download" /> {{ $label }}</a>
        @endforeach
    </div>
</section>

<div class="row g-4 mb-4">
    <div class="col-12 col-xl-6">
        <section class="panel-card h-100" aria-labelledby="methods-heading">
            <div class="panel-header"><div><span class="section-kicker">Collections</span><h2 id="methods-heading">Payment methods</h2></div></div>
            @if($paymentMethods->isEmpty())
                <x-ui.empty-state title="No payments" message="No posted receipts fall inside this date range." />
            @else
                <div class="table-responsive"><table class="table app-table align-middle mb-0"><thead><tr><th>Method</th><th class="text-end">Receipts</th><th class="text-end">Amount</th></tr></thead><tbody>
                @foreach($paymentMethods as $method => $summary)<tr><td><strong>{{ str($method)->replace('_', ' ')->title() }}</strong></td><td class="text-end">{{ $summary['count'] }}</td><td class="text-end amount-cell">₹{{ number_format($summary['total'], 2) }}</td></tr>@endforeach
                </tbody></table></div>
            @endif
        </section>
    </div>
    <div class="col-12 col-xl-6">
        <section class="panel-card h-100" aria-labelledby="metals-heading">
            <div class="panel-header"><div><span class="section-kicker">Inventory mix</span><h2 id="metals-heading">Metal performance</h2></div></div>
            @if($metalSummary->isEmpty())
                <x-ui.empty-state title="No item activity" message="Issued invoice items will be summarized here." />
            @else
                <div class="table-responsive"><table class="table app-table align-middle mb-0"><thead><tr><th>Metal</th><th class="text-end">Lines</th><th class="text-end">Weight</th><th class="text-end">Value</th></tr></thead><tbody>
                @foreach($metalSummary as $metal)<tr><td><strong>{{ str($metal->metal_type)->title() }}</strong></td><td class="text-end">{{ number_format($metal->line_count) }}</td><td class="text-end">{{ number_format((float)$metal->weight, 3) }} g</td><td class="text-end amount-cell">₹{{ number_format((float)$metal->total, 2) }}</td></tr>@endforeach
                </tbody></table></div>
            @endif
        </section>
    </div>
</div>

<div class="row g-4">
    <div class="col-12 col-xl-5">
        <section class="panel-card h-100" aria-labelledby="top-customers-heading">
            <div class="panel-header"><div><span class="section-kicker">Customers</span><h2 id="top-customers-heading">Top customers</h2></div></div>
            @if($topCustomers->isEmpty())
                <x-ui.empty-state title="No customer sales" message="Customer rankings will appear after bills are issued." />
            @else
                <div class="table-responsive"><table class="table app-table align-middle mb-0"><thead><tr><th>Customer</th><th class="text-end">Bills</th><th class="text-end">Sales</th></tr></thead><tbody>
                @foreach($topCustomers as $summary)<tr><td><strong>{{ $summary['customer']->display_name }}</strong><small class="d-block">{{ $summary['customer']->mobile }}</small></td><td class="text-end">{{ $summary['invoices'] }}</td><td class="text-end amount-cell">₹{{ number_format($summary['total'], 2) }}</td></tr>@endforeach
                </tbody></table></div>
            @endif
        </section>
    </div>
    <div class="col-12 col-xl-7">
        <section class="panel-card h-100" aria-labelledby="report-invoices-heading">
            <div class="panel-header"><div><span class="section-kicker">Sales ledger</span><h2 id="report-invoices-heading">Latest invoices in range</h2></div><span class="record-count">{{ $invoices->count() }} total</span></div>
            @if($invoices->isEmpty())
                <x-ui.empty-state title="No invoices" message="No issued invoices fall inside this date range." />
            @else
                <div class="table-responsive"><table class="table app-table align-middle mb-0"><thead><tr><th>Invoice</th><th>Customer</th><th>Date</th><th class="text-end">Total</th></tr></thead><tbody>
                @foreach($invoices->take(10) as $invoice)<tr><td><a href="{{ route('admin.invoices.show', $invoice) }}"><strong>{{ $invoice->invoice_number }}</strong></a></td><td>{{ $invoice->customer->display_name }}</td><td>{{ $invoice->invoice_date->format('d M Y') }}</td><td class="text-end amount-cell">₹{{ number_format((float)$invoice->grand_total, 2) }}</td></tr>@endforeach
                </tbody></table></div>
            @endif
        </section>
    </div>
</div>
@endsection
