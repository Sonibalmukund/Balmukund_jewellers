@extends('layouts.app', [
    'pageTitle' => 'Customers',
    'breadcrumbs' => ['Dashboard' => route('admin.dashboard'), 'Customers' => null],
])

@section('content')
    <x-ui.page-heading title="Customers" kicker="Customer management"
        subtitle="Search customer profiles, review balances, and open complete billing history.">
        <x-slot:actions>
            <a href="{{ route('admin.customers.create') }}" class="btn btn-gold d-inline-flex align-items-center gap-2">
                <x-ui.icon name="plus" /> Add customer
            </a>
        </x-slot:actions>
    </x-ui.page-heading>

    <section class="panel-card" aria-labelledby="customer-list-heading">
        <div class="panel-header panel-header-toolbar">
            <div>
                <span class="section-kicker">Directory</span>
                <h2 id="customer-list-heading">Customer records</h2>
            </div>
            <x-ui.table-toolbar :action="route('admin.customers.index')" placeholder="Search name or mobile..." :value="$search" />
        </div>

        @if ($customers->isEmpty())
            <x-ui.empty-state
                :title="$search ? 'No matching customers' : 'No customers yet'"
                :message="$search ? 'Try a different name or mobile number.' : 'Create the first customer to begin billing.'" />
        @else
            <div class="table-responsive">
                <table class="table app-table customer-table align-middle mb-0">
                    <thead>
                    <tr><th>Customer</th><th>Mobile</th><th class="text-center">Bills</th><th class="text-end">Received</th><th class="text-end">Outstanding</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                    @foreach ($customers as $customer)
                        <tr>
                            <td>
                                <strong class="d-block table-primary-text" dir="auto">{{ $customer->display_name }}</strong>
                                @if ($customer->name_en && $customer->name_gu)
                                    <small>{{ $customer->name_en }}</small>
                                @elseif ($customer->email)
                                    <small>{{ $customer->email }}</small>
                                @endif
                            </td>
                            <td><span class="mobile-value">{{ $customer->mobile }}</span></td>
                            <td class="text-center">{{ $customer->invoices_count }}</td>
                            <td class="text-end amount-cell">₹{{ number_format((float) ($customer->received_total ?? 0), 2) }}</td>
                            <td class="text-end amount-cell {{ bccomp($customer->outstandingBalance(), '0', 2) > 0 ? 'text-danger' : 'text-success' }}">
                                ₹{{ number_format((float) $customer->outstandingBalance(), 2) }}
                            </td>
                            <td>
                                <div class="table-actions justify-content-end">
                                    <a href="{{ route('admin.customers.show', $customer) }}" class="icon-button" title="View customer" aria-label="View {{ $customer->display_name }}">
                                        <x-ui.icon name="eye" />
                                    </a>
                                    <a href="{{ route('admin.customers.edit', $customer) }}" class="icon-button" title="Edit customer" aria-label="Edit {{ $customer->display_name }}">
                                        <x-ui.icon name="edit" />
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            @if ($customers->hasPages())
                <div class="panel-pagination">{{ $customers->links() }}</div>
            @endif
        @endif
    </section>
@endsection
