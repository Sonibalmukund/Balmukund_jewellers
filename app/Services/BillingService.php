<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class BillingService
{
    public function __construct(
        private readonly InvoiceService $invoices,
        private readonly PaymentService $payments,
        private readonly MoneyCalculator $money,
    ) {}

    public function createInvoice(array $data, User $creator): Invoice
    {
        return DB::transaction(function () use ($data, $creator): Invoice {
            $invoice = $this->invoices->create($data, $creator);
            $payment = $data['initial_payment'] ?? [];
            $amount = $this->money->money($payment['amount'] ?? 0);
            $adjustment = $this->money->money($payment['settlement_adjustment'] ?? 0);

            if (bccomp($amount, '0', 2) > 0) {
                $this->payments->record([
                    'customer_id' => $invoice->customer_id,
                    'amount' => $amount,
                    'payment_method' => $payment['payment_method'],
                    'transaction_reference' => $payment['transaction_reference'] ?? null,
                    'paid_at' => $payment['paid_at'] ?? now(),
                    'notes' => 'Initial payment for '.$invoice->invoice_number,
                    'allocations' => [[
                        'invoice_id' => $invoice->id,
                        'amount' => $amount,
                        'settlement_adjustment' => $adjustment,
                    ]],
                ], $creator);
            }

            return $invoice->fresh()->load([
                'customer', 'items.costAllocations', 'charges', 'oldGoldExchange', 'paymentAllocations.payment',
            ]);
        });
    }
}
