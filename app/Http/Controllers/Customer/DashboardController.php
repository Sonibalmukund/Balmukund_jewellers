<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $customer = Customer::query()->withBalances()->where('user_id', $request->user()->id)->first();
        abort_unless($customer, 403, 'This account is not linked to a customer profile.');

        $recentInvoices = Invoice::query()
            ->issued()
            ->where('customer_id', $customer->id)
            ->withPaymentSummary()
            ->latest('invoice_date')
            ->latest('id')
            ->limit(5)
            ->get();
        $recentPayments = Payment::query()
            ->where('customer_id', $customer->id)
            ->withSum('allocations', 'amount')
            ->withSum('allocations', 'settlement_adjustment')
            ->latest('paid_at')
            ->latest('id')
            ->limit(5)
            ->get();

        return view('customer.dashboard', [
            'customer' => $customer,
            'recentInvoices' => $recentInvoices,
            'recentPayments' => $recentPayments,
            'totals' => [
                'invoices' => Invoice::query()->issued()->where('customer_id', $customer->id)->count(),
                'billed' => (string) ($customer->billed_total ?? 0),
                'received' => (string) ($customer->received_total ?? 0),
                'kasar' => (string) ($customer->settlement_adjustment_total ?? 0),
                'outstanding' => $customer->outstandingBalance(),
                'advance' => $customer->advanceBalance(),
            ],
        ]);
    }
}
