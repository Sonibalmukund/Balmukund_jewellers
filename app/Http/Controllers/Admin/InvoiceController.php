<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BillingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreInvoiceRequest;
use App\Models\CatalogItem;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\MetalRate;
use App\Services\BillingService;
use App\Services\PdfService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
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
            ->with('customer:id,name_en,name_gu,mobile')
            ->withPaymentSummary()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('invoice_number', 'like', '%'.$search.'%')
                        ->orWhereHas('customer', fn (Builder $customer) => $customer->search($search));
                });
            })
            ->when($paymentStatus === 'unpaid', fn (Builder $query) => $query->whereRaw($settledSql.' = 0', ['posted']))
            ->when($paymentStatus === 'partial', fn (Builder $query) => $query
                ->whereRaw($settledSql.' > 0', ['posted'])
                ->whereRaw($settledSql.' < invoices.grand_total', ['posted']))
            ->when($paymentStatus === 'paid', fn (Builder $query) => $query->whereRaw($settledSql.' >= invoices.grand_total', ['posted']))
            ->when($dateFrom !== '', fn (Builder $query) => $query->whereDate('invoice_date', '>=', $dateFrom))
            ->when($dateTo !== '', fn (Builder $query) => $query->whereDate('invoice_date', '<=', $dateTo))
            ->latest('invoice_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.invoices.index', compact('invoices', 'search', 'paymentStatus', 'dateFrom', 'dateTo'));
    }

    public function create(Request $request): View
    {
        $selectedCustomer = $request->integer('customer')
            ? Customer::query()->find($request->integer('customer'))
            : null;

        return view('admin.invoices.create', [
            'selectedCustomer' => $selectedCustomer,
            'taxEnabled' => (bool) config('billing.tax_enabled'),
            'catalogItems' => CatalogItem::query()->where('is_active', true)
                ->orderBy('metal_type')->orderBy('sort_order')->orderBy('name_en')
                ->get(['id', 'sku', 'name_en', 'name_gu', 'metal_type', 'category', 'default_purity', 'pricing_type', 'default_rate_per_gram', 'default_price']),
            'metalRates' => MetalRate::query()->orderByDesc('effective_date')->get()
                ->unique(fn (MetalRate $rate) => $rate->metal_type.'|'.$rate->purity)
                ->mapWithKeys(fn (MetalRate $rate) => [$rate->metal_type.'|'.$rate->purity => $rate->sale_rate_per_gram]),
        ]);
    }

    public function store(StoreInvoiceRequest $request, BillingService $billing): RedirectResponse
    {
        try {
            $invoice = $billing->createInvoice($request->validated(), $request->user());
        } catch (BillingException $exception) {
            throw ValidationException::withMessages(['invoice' => $exception->getMessage()]);
        }

        return redirect()->route('admin.invoices.show', $invoice)
            ->with('success', 'Invoice '.$invoice->invoice_number.' created successfully.');
    }

    public function show(Invoice $invoice): View
    {
        $this->loadInvoice($invoice);
        $verificationUrl = URL::temporarySignedRoute('public.invoices.verify', now()->addYear(), ['invoice' => $invoice]);
        $sharedPdfUrl = URL::temporarySignedRoute('public.invoices.pdf', now()->addDays(7), ['invoice' => $invoice]);
        $mobile = preg_replace('/\D+/', '', $invoice->customer->mobile);
        if (strlen($mobile) === 10) {
            $mobile = '91'.$mobile;
        }
        $message = "Balmukund Jewellers invoice {$invoice->invoice_number}. Download PDF (valid 7 days): {$sharedPdfUrl}";
        $whatsappUrl = 'https://wa.me/'.$mobile.'?text='.rawurlencode($message);

        return view('admin.invoices.show', compact('invoice', 'verificationUrl', 'whatsappUrl'));
    }

    public function print(Invoice $invoice): View
    {
        $this->loadInvoice($invoice);

        return view('admin.invoices.print', ['invoice' => $invoice, 'isPdf' => false, 'pdfFontData' => null, 'pdfFontBoldData' => null, 'verificationUrl' => URL::temporarySignedRoute('public.invoices.verify', now()->addYear(), ['invoice' => $invoice])]);
    }

    public function pdf(Invoice $invoice, PdfService $pdf): Response
    {
        $this->loadInvoice($invoice);

        return $pdf->download('admin.invoices.print', compact('invoice'), $invoice->invoice_number.'.pdf');
    }

    private function loadInvoice(Invoice $invoice): void
    {
        $invoice->load([
            'customer', 'items.costAllocations', 'charges', 'oldGoldExchange',
            'paymentAllocations.payment' => fn ($query) => $query->orderBy('paid_at'),
            'creator:id,name',
        ]);
    }
}
