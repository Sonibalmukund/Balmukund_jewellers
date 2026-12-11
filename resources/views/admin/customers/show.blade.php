@extends('layouts.app', [
    'pageTitle' => 'Customer Details',
    'breadcrumbs' => ['Dashboard' => route('admin.dashboard'), 'Customers' => route('admin.customers.index'), $customer->display_name => null],
])

@section('content')
    <x-ui.page-heading :title="$customer->display_name" kicker="Customer ledger" :subtitle="$customer->name_en && $customer->name_gu ? $customer->name_en : 'Profile, balances, bills and payment activity.'">
        <x-slot:actions>
            <a href="{{ route('admin.payments.create', ['customer'=>$customer->id]) }}" class="btn btn-gold d-inline-flex align-items-center gap-2"><x-ui.icon name="payments" /> Record payment</a>
            <a href="{{ route('admin.customers.edit', $customer) }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2"><x-ui.icon name="edit" /> Edit</a>
        </x-slot:actions>
    </x-ui.page-heading>

    <section class="customer-summary-grid mb-4" aria-label="Customer totals">
        <x-ui.stat-card label="Total billed" :value="'₹'.number_format((float) ($customer->billed_total ?? 0), 2)" icon="invoice" />
        <x-ui.stat-card label="Payments received" :value="'₹'.number_format((float) ($customer->received_total ?? 0), 2)" icon="payments" tone="success" />
        <x-ui.stat-card label="Outstanding" :value="'₹'.number_format((float) $customer->outstandingBalance(), 2)" icon="pending" tone="danger" />
        <x-ui.stat-card label="Advance" :value="'₹'.number_format((float) $customer->advanceBalance(), 2)" icon="wallet" tone="ink" />
    </section>

    <div class="row g-4 mb-4">
        <div class="col-12 col-xl-4">
            <section class="panel-card customer-profile-card h-100" aria-labelledby="contact-heading">
                <div class="panel-header"><div><span class="section-kicker">Profile</span><h2 id="contact-heading">Contact details</h2></div></div>
                <div class="contact-list">
                    <div class="contact-item"><span class="contact-icon"><x-ui.icon name="phone" /></span><div><small>Mobile</small><strong>{{ $customer->mobile }}</strong></div></div>
                    <div class="contact-item"><span class="contact-icon"><x-ui.icon name="email" /></span><div><small>Email</small><strong>{{ $customer->email ?: 'Not provided' }}</strong></div></div>
                    <div class="contact-item"><span class="contact-icon"><x-ui.icon name="customers" /></span><div><small>Customer portal</small><strong>{{ $customer->user_id ? 'Login enabled' : 'Login not enabled' }}</strong>@if($customer->user_id)<span>{{ $customer->user?->email }}</span>@endif</div></div>
                    <div class="contact-item"><span class="contact-icon"><x-ui.icon name="location" /></span><div><small>Address</small><strong dir="auto">{{ $customer->address_gu ?: ($customer->address_en ?: 'Not provided') }}</strong>@if($customer->address_gu && $customer->address_en)<span>{{ $customer->address_en }}</span>@endif</div></div>
                </div>
            </section>
        </div>

        <div class="col-12 col-xl-8">
            <section class="panel-card h-100" aria-labelledby="customer-bills-heading">
                <div class="panel-header"><div><span class="section-kicker">Billing history</span><h2 id="customer-bills-heading">Past bills</h2></div><span class="record-count">{{ $customer->invoices_count }} total</span></div>
                @if ($invoices->isEmpty())
                    <x-ui.empty-state title="No bills yet" message="This customer’s issued invoices will appear here." />
                @else
                    <div class="table-responsive">
                        <table class="table app-table align-middle mb-0">
                            <thead><tr><th>Invoice</th><th>Date</th><th class="text-end">Total</th><th class="text-end">Paid</th><th>Status</th></tr></thead>
                            <tbody>
                            @foreach ($invoices as $invoice)
                                @php($paid = (string) ($invoice->paid_total ?? 0))
                                @php($adjustment = (string) ($invoice->settlement_adjustment_total ?? 0))
                                @php($status = $invoice->paymentStatus($paid, $adjustment))
                                <tr><td><strong class="table-primary-text">{{ $invoice->invoice_number }}</strong></td><td>{{ $invoice->invoice_date->format('d M Y') }}</td><td class="text-end amount-cell">₹{{ number_format((float) $invoice->grand_total, 2) }}</td><td class="text-end amount-cell">₹{{ number_format((float) $paid, 2) }}</td><td><span class="status-badge status-{{ $status }}">{{ ucfirst($status) }}</span></td></tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($invoices->hasPages())<div class="panel-pagination">{{ $invoices->links() }}</div>@endif
                @endif
            </section>
        </div>
    </div>

    <section class="panel-card" aria-labelledby="payment-activity-heading">
        <div class="panel-header"><div><span class="section-kicker">Ledger</span><h2 id="payment-activity-heading">Recent payment activity</h2></div><span class="record-count">{{ $customer->payments_count }} total</span></div>
        @if ($payments->isEmpty())
            <x-ui.empty-state title="No payments yet" message="Posted receipts will appear here without overwriting earlier records." />
        @else
            <div class="payment-list customer-payment-list">
                @foreach ($payments as $payment)
                    <article class="payment-row">
                        <span class="payment-method-icon">{{ mb_strtoupper(mb_substr($payment->payment_method, 0, 1)) }}</span>
                        <div class="payment-copy"><strong>{{ $payment->receipt_number }}</strong><small>{{ str($payment->payment_method)->replace('_', ' ')->title() }} · {{ $payment->paid_at->format('d M Y, h:i A') }}</small></div>
                        <div class="payment-amount"><strong>₹{{ number_format((float) $payment->amount, 2) }}</strong><small>Applied ₹{{ number_format((float) ($payment->allocations_sum_amount ?? 0), 2) }} · Kasar ₹{{ number_format((float) ($payment->allocations_sum_settlement_adjustment ?? 0), 2) }}</small></div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
@endsection
