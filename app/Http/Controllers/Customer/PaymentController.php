<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\PdfService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $customer = $request->user()->customer;
        abort_unless($customer, 403);
        $search = trim((string) $request->query('search'));
        $method = (string) $request->query('method');
        $status = (string) $request->query('status');

        $payments = Payment::query()
            ->where('customer_id', $customer->id)
            ->withSum('allocations', 'amount')
            ->withSum('allocations', 'settlement_adjustment')
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $nested) use ($search): void {
                $nested->where('receipt_number', 'like', '%'.$search.'%')->orWhere('transaction_reference', 'like', '%'.$search.'%');
            }))
            ->when(in_array($method, ['cash', 'upi', 'bank_transfer', 'card'], true), fn (Builder $query) => $query->where('payment_method', $method))
            ->when(in_array($status, [Payment::STATUS_POSTED, Payment::STATUS_REVERSED], true), fn (Builder $query) => $query->where('status', $status))
            ->latest('paid_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('customer.payments.index', compact('payments', 'search', 'method', 'status'));
    }

    public function show(Payment $payment): View
    {
        Gate::authorize('view', $payment);
        $this->loadPayment($payment);

        return view('customer.payments.show', compact('payment'));
    }

    public function print(Payment $payment): View
    {
        Gate::authorize('view', $payment);
        $this->loadPayment($payment);

        return view('admin.payments.print', [
            'payment' => $payment,
            'isPdf' => false,
            'pdfFontData' => null,
            'pdfFontBoldData' => null,
            'backUrl' => route('customer.payments.show', $payment),
            'pdfUrl' => route('customer.payments.pdf', $payment),
        ]);
    }

    public function pdf(Payment $payment, PdfService $pdf): Response
    {
        Gate::authorize('view', $payment);
        $this->loadPayment($payment);

        return $pdf->download('admin.payments.print', [
            'payment' => $payment,
            'backUrl' => route('customer.payments.show', $payment),
            'pdfUrl' => route('customer.payments.pdf', $payment),
        ], $payment->receipt_number.'.pdf');
    }

    private function loadPayment(Payment $payment): void
    {
        $payment->load(['customer', 'receiver:id,name', 'allocations.invoice', 'reversalOf:id,receipt_number', 'reversals:id,reversal_of_id,receipt_number']);
    }
}
