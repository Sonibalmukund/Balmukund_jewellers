<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\PdfService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $customer = $request->user()->customer;
        abort_unless($customer, 403);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'payment_status' => ['nullable', Rule::in(['unpaid', 'partial', 'paid'])],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ]);
        $search = trim((string) ($filters['search'] ?? ''));
        $paymentStatus = (string) ($filters['payment_status'] ?? '');
        $dateFrom = (string) ($filters['date_from'] ?? '');
        $dateTo = (string) ($filters['date_to'] ?? '');
        $settledSql = 'COALESCE((SELECT SUM(payment_allocations.amount + payment_allocations.settlement_adjustment) FROM payment_allocations INNER JOIN payments ON payments.id = payment_allocations.payment_id WHERE payment_allocations.invoice_id = invoices.id AND payments.status = ?), 0)';

        $invoices = Invoice::query()
            ->issued()
            ->where('customer_id', $customer->id)
            ->withPaymentSummary()
            ->when($search !== '', fn (Builder $query) => $query->where('invoice_number', 'like', '%'.$search.'%'))
            ->when($paymentStatus === 'unpaid', fn (Builder $query) => $query->whereRaw($settledSql.' = 0', [Payment::STATUS_POSTED]))
            ->when($paymentStatus === 'partial', fn (Builder $query) => $query->whereRaw($settledSql.' > 0', [Payment::STATUS_POSTED])->whereRaw($settledSql.' < invoices.grand_total', [Payment::STATUS_POSTED]))
            ->when($paymentStatus === 'paid', fn (Builder $query) => $query->whereRaw($settledSql.' >= invoices.grand_total', [Payment::STATUS_POSTED]))
            ->when($dateFrom !== '', fn (Builder $query) => $query->whereDate('invoice_date', '>=', $dateFrom))
            ->when($dateTo !== '', fn (Builder $query) => $query->whereDate('invoice_date', '<=', $dateTo))
            ->latest('invoice_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('customer.invoices.index', compact('invoices', 'search', 'paymentStatus', 'dateFrom', 'dateTo'));
    }

    public function show(Invoice $invoice): View
    {
        Gate::authorize('view', $invoice);
        $this->loadInvoice($invoice);

        return view('customer.invoices.show', compact('invoice'));
    }

    public function print(Invoice $invoice): View
    {
        Gate::authorize('view', $invoice);
        $this->loadInvoice($invoice);

        return view('admin.invoices.print', [
            'invoice' => $invoice,
            'isPdf' => false,
            'pdfFontData' => null,
            'pdfFontBoldData' => null,
            'backUrl' => route('customer.invoices.show', $invoice),
            'pdfUrl' => route('customer.invoices.pdf', $invoice),
        ]);
    }

    public function pdf(Invoice $invoice, PdfService $pdf): Response
    {
        Gate::authorize('view', $invoice);
        $this->loadInvoice($invoice);

        return $pdf->download('admin.invoices.print', [
            'invoice' => $invoice,
            'backUrl' => route('customer.invoices.show', $invoice),
            'pdfUrl' => route('customer.invoices.pdf', $invoice),
        ], $invoice->invoice_number.'.pdf');
    }

    private function loadInvoice(Invoice $invoice): void
    {
        $invoice->load([
            'customer', 'items', 'charges',
            'paymentAllocations.payment' => fn ($query) => $query->orderBy('paid_at'),
            'creator:id,name',
        ]);
    }
}
