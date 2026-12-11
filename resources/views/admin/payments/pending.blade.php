@extends('layouts.app', [
    'pageTitle' => 'Pending Payments',
    'breadcrumbs' => ['Dashboard' => route('admin.dashboard'), 'Pending Payments' => null],
])

@section('content')
    <x-ui.page-heading title="Pending payments" kicker="Receivables"
        subtitle="Review every issued invoice with an unpaid balance and collect against the correct customer ledger.">
        <x-slot:actions>
            <a href="{{ route('admin.payments.create') }}" class="btn btn-gold d-inline-flex align-items-center gap-2"><x-ui.icon name="plus" /> Record payment</a>
        </x-slot:actions>
    </x-ui.page-heading>

    <section class="payment-summary-grid mb-4" aria-label="Pending payment totals">
        <x-ui.stat-card label="Outstanding invoices" :value="number_format($invoices->total())" icon="invoice" />
        <x-ui.stat-card label="Customers with dues" :value="number_format($customersDue)" icon="customers" tone="ink" />
        <x-ui.stat-card label="Total pending" :value="'₹'.number_format((float) $pendingTotal, 2)" icon="pending" tone="danger" />
    </section>

    <section class="panel-card" aria-labelledby="pending-list-heading">
        <div class="panel-header panel-header-toolbar">
            <div><span class="section-kicker">Oldest first</span><h2 id="pending-list-heading">Invoices awaiting payment</h2></div>
            <x-ui.table-toolbar :action="route('admin.payments.pending')" placeholder="Search invoice, name or mobile..." :value="$search" />
        </div>

        @if ($invoices->isEmpty())
            <x-ui.empty-state :title="$search ? 'No matching dues' : 'All payments are up to date'"
                :message="$search ? 'Try a different invoice number, customer name, or mobile.' : 'New unpaid and partially paid invoices will appear here.'" />
        @else
            <div class="table-responsive">
                <table class="table app-table payment-table align-middle mb-0">
                    <thead><tr><th>Invoice</th><th>Customer</th><th>Date</th><th class="text-end">Bill total</th><th class="text-end">Paid</th><th class="text-end">Due</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                    @foreach ($invoices as $invoice)
                        @php($paid = (string) ($invoice->paid_total ?? 0))
                        @php($adjustment = (string) ($invoice->settlement_adjustment_total ?? 0))
                        @php($due = bcsub(bcsub((string) $invoice->grand_total, $paid, 2), $adjustment, 2))
                        <tr>
                            <td><a class="table-primary-link" href="{{ route('admin.invoices.show', $invoice) }}">{{ $invoice->invoice_number }}</a><small class="d-block">{{ $invoice->paymentStatus($paid, $adjustment) === 'partial' ? 'Partially paid' : 'Unpaid' }}</small></td>
                            <td><strong class="d-block table-primary-text" dir="auto">{{ $invoice->customer->display_name }}</strong><small>{{ $invoice->customer->mobile }}</small></td>
                            <td>{{ $invoice->invoice_date->format('d M Y') }}</td>
                            <td class="text-end amount-cell">₹{{ number_format((float) $invoice->grand_total, 2) }}</td>
                            <td class="text-end amount-cell text-success">₹{{ number_format((float) $paid, 2) }}</td>
                            <td class="text-end amount-cell text-danger">₹{{ number_format((float) $due, 2) }}</td>
                            <td class="text-end"><a class="btn btn-sm btn-gold" href="{{ route('admin.payments.create', ['customer' => $invoice->customer_id, 'invoice' => $invoice->id]) }}">Collect</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if ($invoices->hasPages())<div class="panel-pagination">{{ $invoices->links() }}</div>@endif
        @endif
    </section>
@endsection
