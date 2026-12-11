<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\PdfService;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PublicInvoiceController extends Controller
{
    public function verify(Invoice $invoice): View
    {
        $invoice->load('customer:id,name_en,name_gu,mobile');

        return view('public.invoice-verification', compact('invoice'));
    }

    public function pdf(Invoice $invoice, PdfService $pdf): Response
    {
        $invoice->load(['customer', 'items', 'charges', 'oldGoldExchange', 'paymentAllocations.payment', 'creator:id,name']);

        return $pdf->download('admin.invoices.print', compact('invoice'), $invoice->invoice_number.'.pdf');
    }
}
