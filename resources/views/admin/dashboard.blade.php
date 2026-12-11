@extends('layouts.app', [
    'pageTitle' => 'Dashboard',
    'breadcrumbs' => ['Dashboard' => null],
])

@section('content')
    <section class="page-intro mb-4" aria-labelledby="dashboard-heading">
        <div>
            <span class="section-kicker">Store overview</span>
            <h2 id="dashboard-heading">Namaste, {{ Str::before(auth()->user()->name, ' ') }}</h2>
            <p>Here is today’s billing and collection position.</p>
        </div>
        <div class="today-chip">
            <x-ui.icon name="today" />
            <span>{{ now()->format('d M Y') }}</span>
        </div>
    </section>

    <section class="stats-grid mb-4" aria-label="Business totals">
        <x-ui.stat-card label="Customers" :value="number_format($totals['customers'])" icon="customers" />
        <x-ui.stat-card label="Invoices" :value="number_format($totals['bills'])" icon="invoice" tone="ink" />
        <x-ui.stat-card label="Total billed" :value="'₹'.number_format((float) $totals['billed'], 2)" icon="rupee" />
        <x-ui.stat-card label="Payments received" :value="'₹'.number_format((float) $totals['received'], 2)" icon="payments" tone="success" />
        <x-ui.stat-card label="Total Kasar" :value="'₹'.number_format((float) $totals['kasar'], 2)" icon="rupee" tone="ink" />
        <x-ui.stat-card label="Pending balance" :value="'₹'.number_format((float) $totals['outstanding'], 2)" icon="pending" tone="danger" />
        <x-ui.stat-card label="Today’s sales" :value="'₹'.number_format((float) $totals['today_sales'], 2)" icon="today" tone="ink" />
        <x-ui.stat-card label="Today’s collections" :value="'₹'.number_format((float) $totals['today_collections'], 2)" icon="wallet" tone="success" />
        <x-ui.stat-card label="Vendor purchases" :value="'₹'.number_format((float) $totals['purchases'], 2)" icon="invoice" />
        <x-ui.stat-card label="Vendor outstanding" :value="'₹'.number_format((float) $totals['vendor_outstanding'], 2)" icon="pending" tone="danger" />
        <x-ui.stat-card label="Stock cost value" :value="'₹'.number_format((float) $totals['inventory_value'], 2)" icon="diamond" tone="ink" />
        <x-ui.stat-card label="Gross earning" :value="'₹'.number_format((float) $totals['gross_profit'], 2)" icon="chart" tone="success" />
    </section>

    <div class="row g-4">
        <div class="col-12 col-xl-7">
            <section class="panel-card h-100" aria-labelledby="recent-bills-heading">
                <div class="panel-header">
                    <div>
                        <span class="section-kicker">Billing</span>
                        <h2 id="recent-bills-heading">Recent bills</h2>
                    </div>
                    <span class="record-count">{{ $recentInvoices->count() }} latest</span>
                </div>

                @if ($recentInvoices->isEmpty())
                    <x-ui.empty-state title="No bills yet" message="New invoices will appear here after billing begins." />
                @else
                    <div class="table-responsive">
                        <table class="table app-table align-middle mb-0">
                            <thead><tr><th>Invoice</th><th>Customer</th><th>Date</th><th class="text-end">Total</th><th>Status</th></tr></thead>
                            <tbody>
                            @foreach ($recentInvoices as $invoice)
                                @php($paymentStatus = $invoice->paymentStatus((string) ($invoice->paid_total ?? 0), (string) ($invoice->settlement_adjustment_total ?? 0)))
                                <tr>
                                    <td><strong class="table-primary-text">{{ $invoice->invoice_number }}</strong></td>
                                    <td>
                                        <span class="d-block table-primary-text">{{ $invoice->customer->display_name }}</span>
                                        <small>{{ $invoice->customer->mobile }}</small>
                                    </td>
                                    <td>{{ $invoice->invoice_date->format('d M Y') }}</td>
                                    <td class="text-end amount-cell">₹{{ number_format((float) $invoice->grand_total, 2) }}</td>
                                    <td><span class="status-badge status-{{ $paymentStatus }}">{{ ucfirst($paymentStatus) }}</span></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        <div class="col-12 col-xl-5">
            <section class="panel-card h-100" aria-labelledby="recent-payments-heading">
                <div class="panel-header">
                    <div>
                        <span class="section-kicker">Collections</span>
                        <h2 id="recent-payments-heading">Recent payments</h2>
                    </div>
                    <span class="record-count">{{ $recentPayments->count() }} latest</span>
                </div>

                @if ($recentPayments->isEmpty())
                    <x-ui.empty-state title="No payments yet" message="Recorded collections will appear here chronologically." />
                @else
                    <div class="payment-list">
                        @foreach ($recentPayments as $payment)
                            <article class="payment-row">
                                <span class="payment-method-icon">{{ mb_strtoupper(mb_substr($payment->payment_method, 0, 1)) }}</span>
                                <div class="payment-copy">
                                    <strong>{{ $payment->customer->display_name }}</strong>
                                    <small>{{ $payment->receipt_number }} · {{ str($payment->payment_method)->replace('_', ' ')->title() }}</small>
                                </div>
                                <div class="payment-amount">
                                    <strong>₹{{ number_format((float) $payment->amount, 2) }}</strong>
                                    <small>{{ $payment->paid_at->format('d M, h:i A') }}</small>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection
