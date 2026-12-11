<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\DashboardService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(DashboardService $dashboard): View
    {
        return view('admin.dashboard', [
            'totals' => $dashboard->totals(),
            'recentInvoices' => Invoice::query()
                ->issued()
                ->with(['customer:id,name_en,name_gu,mobile'])
                ->withPaymentSummary()
                ->latest('invoice_date')
                ->latest('id')
                ->limit(6)
                ->get(),
            'recentPayments' => Payment::query()
                ->posted()
                ->with('customer:id,name_en,name_gu,mobile')
                ->latest('paid_at')
                ->limit(6)
                ->get(),
        ]);
    }
}
