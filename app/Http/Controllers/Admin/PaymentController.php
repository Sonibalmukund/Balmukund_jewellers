<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BillingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AllocatePaymentRequest;
use App\Http\Requests\Admin\ReversePaymentRequest;
use App\Http\Requests\Admin\StorePaymentRequest;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\PaymentService;
use App\Services\PdfService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function pending(Request $request): View
    {
        $search = trim((string) $request->query('search'));
        $query = $this->outstandingInvoices()
            ->with('customer:id,name_en,name_gu,mobile')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('invoice_number', 'like', '%'.$search.'%')
                        ->orWhereHas('customer', fn (Builder $customer) => $customer->search($search));
                });
            });

        $allPending = (clone $query)->get(['invoices.*']);
        $pendingTotal = $allPending->reduce(
            fn (string $carry, Invoice $invoice): string => bcadd($carry, $this->outstandingFromSummary($invoice), 2),
            '0.00',
        );
        $customersDue = $allPending->pluck('customer_id')->unique()->count();
        $invoices = $query->orderBy('invoice_date')->orderBy('id')->paginate(15)->withQueryString();

        return view('admin.payments.pending', compact('invoices', 'search', 'pendingTotal', 'customersDue'));
    }

    public function create(Request $request): View
    {
        $customerId = $request->integer('customer') ?: (int) $request->old('customer_id');
        $selectedCustomer = $customerId ? Customer::query()->withBalances()->find($customerId) : null;
        $invoices = $selectedCustomer
            ? $this->outstandingInvoices()->where('customer_id', $selectedCustomer->id)->orderBy('invoice_date')->get()
            : collect();
        $preferredInvoiceId = $request->integer('invoice');
        if (! $invoices->contains('id', $preferredInvoiceId)) {
            $preferredInvoiceId = 0;
        }

        return view('admin.payments.create', [
            'selectedCustomer' => $selectedCustomer,
            'invoices' => $invoices,
            'preferredInvoiceId' => $preferredInvoiceId,
            'allowAdvances' => (bool) config('billing.allow_unapplied_advances'),
        ]);
    }

    public function store(StorePaymentRequest $request, PaymentService $payments): RedirectResponse
    {
        $data = $request->validated();
        $data['allocations'] = collect($data['allocations'] ?? [])
            ->filter(fn (array $allocation): bool => (float) ($allocation['amount'] ?? 0) > 0
                || (float) ($allocation['settlement_adjustment'] ?? 0) > 0)
            ->values()
            ->all();

        try {
            $payment = $payments->record($data, $request->user());
        } catch (BillingException $exception) {
            throw ValidationException::withMessages(['payment' => $exception->getMessage()]);
        }

        return redirect()->route('admin.payments.show', $payment)
            ->with('success', 'Payment '.$payment->receipt_number.' recorded successfully.');
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));
        $method = (string) $request->query('method');
        $status = (string) $request->query('status');
        $dateFrom = (string) $request->query('date_from');
        $dateTo = (string) $request->query('date_to');

        $payments = Payment::query()
            ->with(['customer:id,name_en,name_gu,mobile', 'receiver:id,name'])
            ->withSum('allocations', 'amount')
            ->withSum('allocations', 'settlement_adjustment')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('receipt_number', 'like', '%'.$search.'%')
                        ->orWhere('transaction_reference', 'like', '%'.$search.'%')
                        ->orWhereHas('customer', fn (Builder $customer) => $customer->search($search));
                });
            })
            ->when(in_array($method, ['cash', 'upi', 'bank_transfer', 'card'], true), fn (Builder $query) => $query->where('payment_method', $method))
            ->when(in_array($status, [Payment::STATUS_POSTED, Payment::STATUS_REVERSED], true), fn (Builder $query) => $query->where('status', $status))
            ->when($dateFrom !== '', fn (Builder $query) => $query->whereDate('paid_at', '>=', $dateFrom))
            ->when($dateTo !== '', fn (Builder $query) => $query->whereDate('paid_at', '<=', $dateTo))
            ->latest('paid_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.payments.index', compact('payments', 'search', 'method', 'status', 'dateFrom', 'dateTo'));
    }

    public function show(Payment $payment): View
    {
        $this->loadPayment($payment);
        $outstandingInvoices = $payment->status === Payment::STATUS_POSTED && bccomp($payment->unappliedAmount(), '0', 2) > 0
            ? $this->outstandingInvoices()->where('customer_id', $payment->customer_id)->orderBy('invoice_date')->get()
            : collect();

        $sharedPdfUrl = URL::temporarySignedRoute('public.payments.pdf', now()->addDays(7), ['payment' => $payment]);
        $mobile = preg_replace('/\D+/', '', $payment->customer->mobile);
        if (strlen($mobile) === 10) {
            $mobile = '91'.$mobile;
        }
        $message = "Balmukund Jewellers receipt {$payment->receipt_number}. Download PDF (valid 7 days): {$sharedPdfUrl}";
        $whatsappUrl = 'https://wa.me/'.$mobile.'?text='.rawurlencode($message);

        return view('admin.payments.show', compact('payment', 'outstandingInvoices', 'whatsappUrl'));
    }

    public function print(Payment $payment): View
    {
        $this->loadPayment($payment);

        return view('admin.payments.print', ['payment' => $payment, 'isPdf' => false, 'pdfFontData' => null, 'pdfFontBoldData' => null]);
    }

    public function pdf(Payment $payment, PdfService $pdf): Response
    {
        $this->loadPayment($payment);

        return $pdf->download('admin.payments.print', compact('payment'), $payment->receipt_number.'.pdf');
    }

    public function allocate(AllocatePaymentRequest $request, Payment $payment, PaymentService $payments): RedirectResponse
    {
        try {
            $payments->allocate($payment, $request->validated('allocations'), $request->user());
        } catch (BillingException $exception) {
            throw ValidationException::withMessages(['allocations' => $exception->getMessage()]);
        }

        return redirect()->route('admin.payments.show', $payment)
            ->with('success', 'Advance allocated successfully.');
    }

    public function reverse(ReversePaymentRequest $request, Payment $payment, PaymentService $payments): RedirectResponse
    {
        try {
            $payments->reverse($payment, $request->validated('reason'), $request->user());
        } catch (BillingException $exception) {
            throw ValidationException::withMessages(['reason' => $exception->getMessage()]);
        }

        return redirect()->route('admin.payments.show', $payment)
            ->with('success', 'Payment reversed. The original receipt remains in history.');
    }

    private function outstandingInvoices(): Builder
    {
        return Invoice::query()
            ->issued()
            ->withPaymentSummary()
            ->whereRaw(
                'invoices.grand_total > COALESCE((SELECT SUM(payment_allocations.amount + payment_allocations.settlement_adjustment) FROM payment_allocations INNER JOIN payments ON payments.id = payment_allocations.payment_id WHERE payment_allocations.invoice_id = invoices.id AND payments.status = ?), 0)',
                [Payment::STATUS_POSTED],
            );
    }

    private function loadPayment(Payment $payment): void
    {
        $payment->load([
            'customer', 'receiver:id,name', 'allocations.invoice', 'reversalOf:id,receipt_number',
            'reversals:id,reversal_of_id,receipt_number,paid_at,reversal_reason',
        ]);
    }

    private function outstandingFromSummary(Invoice $invoice): string
    {
        return bcsub(
            bcsub((string) $invoice->grand_total, (string) ($invoice->paid_total ?? 0), 2),
            (string) ($invoice->settlement_adjustment_total ?? 0),
            2,
        );
    }
}
