<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BillingException;
use App\Http\Controllers\Controller;
use App\Models\Purchase;
use App\Services\PurchaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class VendorPaymentController extends Controller
{
    public function store(Request $request, Purchase $purchase, PurchaseService $service): RedirectResponse
    {
        $data = $request->validate(['amount' => ['required', 'numeric', 'gt:0'], 'payment_method' => ['required', Rule::in(['cash', 'upi', 'bank_transfer', 'card', 'cheque'])], 'paid_at' => ['required', 'date', 'before_or_equal:today'], 'transaction_reference' => ['nullable', 'string', 'max:255'], 'notes' => ['nullable', 'string', 'max:500']]);
        try {
            $service->pay($purchase, $data, $request->user());
        } catch (BillingException $e) {
            throw ValidationException::withMessages(['amount' => $e->getMessage()]);
        }

        return back()->with('success', 'Vendor payment recorded successfully.');
    }
}
