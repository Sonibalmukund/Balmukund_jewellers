@extends('layouts.app', [
    'pageTitle' => 'Payment History',
    'breadcrumbs' => ['Dashboard' => route('admin.dashboard'), 'Payment History' => null],
])

@section('content')
    <x-ui.page-heading title="Payment history" kicker="Receipt ledger" subtitle="Search posted receipts, allocations, transaction references, and preserved reversals.">
        <x-slot:actions><a href="{{ route('admin.payments.create') }}" class="btn btn-gold d-inline-flex align-items-center gap-2"><x-ui.icon name="plus" /> Record payment</a></x-slot:actions>
    </x-ui.page-heading>

    <section class="panel-card" aria-labelledby="payment-history-heading">
        <div class="panel-header payment-filter-header">
            <div><span class="section-kicker">Ledger</span><h2 id="payment-history-heading">All receipts</h2></div>
            <form method="GET" action="{{ route('admin.payments.index') }}" class="payment-filters">
                <input class="form-control" name="search" value="{{ $search }}" placeholder="Receipt, name, mobile or reference">
                <select class="form-select" name="method"><option value="">All methods</option>@foreach(['cash'=>'Cash','upi'=>'UPI','bank_transfer'=>'Bank transfer','card'=>'Card'] as $value=>$label)<option value="{{ $value }}" @selected($method===$value)>{{ $label }}</option>@endforeach</select>
                <select class="form-select" name="status"><option value="">All statuses</option><option value="posted" @selected($status==='posted')>Posted</option><option value="reversed" @selected($status==='reversed')>Reversed</option></select>
                <input class="form-control" type="date" name="date_from" value="{{ $dateFrom }}" aria-label="From date">
                <input class="form-control" type="date" name="date_to" value="{{ $dateTo }}" aria-label="To date">
                <button class="btn btn-outline-secondary" type="submit">Filter</button>
                @if($search || $method || $status || $dateFrom || $dateTo)<a class="btn btn-link" href="{{ route('admin.payments.index') }}">Clear</a>@endif
            </form>
        </div>

        @if ($payments->isEmpty())
            <x-ui.empty-state title="No payments found" message="Try changing the filters, or record the first payment receipt." />
        @else
            <div class="table-responsive">
                <table class="table app-table payment-history-table align-middle mb-0">
                    <thead><tr><th>Receipt</th><th>Customer</th><th>Date</th><th>Method</th><th>Reference</th><th class="text-end">Amount</th><th class="text-end">Applied</th><th class="text-end">Kasar</th><th>Status</th><th></th></tr></thead>
                    <tbody>@foreach($payments as $payment)<tr>
                        <td><a class="table-primary-link" href="{{ route('admin.payments.show', $payment) }}">{{ $payment->receipt_number }}</a></td>
                        <td><strong class="d-block table-primary-text" dir="auto">{{ $payment->customer->display_name }}</strong><small>{{ $payment->customer->mobile }}</small></td>
                        <td>{{ $payment->paid_at->format('d M Y') }}<small class="d-block">{{ $payment->paid_at->format('h:i A') }}</small></td>
                        <td>{{ str($payment->payment_method)->replace('_',' ')->title() }}</td>
                        <td>{{ $payment->transaction_reference ?: '—' }}</td>
                        <td class="text-end amount-cell">₹{{ number_format((float)$payment->amount,2) }}</td>
                        <td class="text-end amount-cell">₹{{ number_format((float)($payment->allocations_sum_amount ?? 0),2) }}</td>
                        <td class="text-end amount-cell">₹{{ number_format((float)($payment->allocations_sum_settlement_adjustment ?? 0),2) }}</td>
                        <td><span class="status-badge status-{{ $payment->status }}">{{ ucfirst($payment->status) }}</span></td>
                        <td>
                            <div class="table-actions justify-content-end">
                                <a href="{{ route('admin.payments.show', $payment) }}" class="icon-button" title="View receipt" aria-label="View {{ $payment->receipt_number }}">
                                    <x-ui.icon name="eye" />
                                </a>
                                <a href="{{ route('admin.payments.print', $payment) }}" class="icon-button" title="Print receipt" aria-label="Print {{ $payment->receipt_number }}" target="_blank">
                                    <x-ui.icon name="print" />
                                </a>
                            </div>
                        </td>
                    </tr>@endforeach</tbody>
                </table>
            </div>
            @if($payments->hasPages())<div class="panel-pagination">{{ $payments->links() }}</div>@endif
        @endif
    </section>
@endsection
