<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\PdfService;
use Illuminate\Http\Response;

class PublicPaymentController extends Controller
{
    public function pdf(Payment $payment, PdfService $pdf): Response
    {
        $payment->load(['customer', 'receiver:id,name', 'allocations.invoice', 'reversalOf', 'reversals']);

        return $pdf->download('admin.payments.print', compact('payment'), $payment->receipt_number.'.pdf');
    }
}
