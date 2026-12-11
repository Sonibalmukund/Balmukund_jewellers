<?php

namespace App\Services;

use App\Exceptions\BillingException;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function __construct(
        private readonly DocumentNumberGenerator $numbers,
        private readonly MoneyCalculator $money,
        private readonly AuditLogger $audit,
    ) {}

    public function record(array $data, User $receiver): Payment
    {
        return DB::transaction(function () use ($data, $receiver): Payment {
            $amount = $this->money->money($data['amount'] ?? 0);
            $this->money->assertPositive($amount, 'Payment amount');
            if (blank($data['customer_id'] ?? null) || blank($data['payment_method'] ?? null)) {
                throw new BillingException('Customer and payment method are required.');
            }
            if (! in_array($data['payment_method'], ['cash', 'upi', 'bank_transfer', 'card'], true)) {
                throw new BillingException('Unsupported payment method.');
            }

            if ($key = ($data['idempotency_key'] ?? null)) {
                $existing = Payment::query()->where('idempotency_key', $key)->first();
                if ($existing) {
                    if ((int) $existing->customer_id !== (int) $data['customer_id'] || bccomp((string) $existing->amount, $amount, 2) !== 0) {
                        throw new BillingException('Idempotency key was already used for a different payment.');
                    }

                    return $existing->load('allocations');
                }
            }

            $payment = Payment::query()->create([
                'customer_id' => $data['customer_id'],
                'receipt_number' => $this->numbers->next('receipt', config('billing.receipt_prefix', 'RCP')),
                'amount' => $amount,
                'payment_method' => $data['payment_method'],
                'transaction_reference' => $data['transaction_reference'] ?? null,
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'paid_at' => $data['paid_at'] ?? now(),
                'received_by' => $receiver->id,
                'status' => Payment::STATUS_POSTED,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->allocateLocked($payment, $data['allocations'] ?? []);
            if (! config('billing.allow_unapplied_advances') && bccomp($payment->fresh()->unappliedAmount(), '0', 2) > 0) {
                throw new BillingException('The full payment must be allocated because advances are disabled.');
            }
            $this->audit->record('payment.posted', $payment, $receiver, null, $payment->load('allocations')->toArray());

            return $payment->fresh()->load(['customer', 'allocations.invoice']);
        });
    }

    public function allocate(Payment $payment, array $allocations, User $actor): Payment
    {
        return DB::transaction(function () use ($payment, $allocations, $actor): Payment {
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $before = $locked->load('allocations')->toArray();
            $this->allocateLocked($locked, $allocations);
            $this->audit->record('payment.allocated', $locked, $actor, $before, $locked->fresh()->load('allocations')->toArray());

            return $locked->fresh()->load(['allocations.invoice']);
        });
    }

    public function reverse(Payment $payment, string $reason, User $actor): Payment
    {
        return DB::transaction(function () use ($payment, $reason, $actor): Payment {
            $original = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($original->status !== Payment::STATUS_POSTED || blank($reason)) {
                throw new BillingException('Only a posted payment can be reversed, with a reason.');
            }

            $before = $original->toArray();
            $original->update(['status' => Payment::STATUS_REVERSED, 'reversal_reason' => $reason]);
            $reversal = Payment::query()->create([
                'customer_id' => $original->customer_id,
                'receipt_number' => $this->numbers->next('reversal', 'REV'),
                'amount' => $original->amount,
                'payment_method' => $original->payment_method,
                'transaction_reference' => $original->transaction_reference,
                'paid_at' => now(),
                'received_by' => $actor->id,
                'status' => Payment::STATUS_REVERSED,
                'reversal_of_id' => $original->id,
                'reversal_reason' => $reason,
            ]);
            $this->audit->record('payment.reversed', $original, $actor, $before, $original->fresh()->toArray());

            return $reversal;
        });
    }

    private function allocateLocked(Payment $payment, array $allocations): void
    {
        if ($payment->status !== Payment::STATUS_POSTED) {
            throw new BillingException('Only posted payments can be allocated.');
        }

        $grouped = [];
        foreach ($allocations as $allocation) {
            $invoiceId = (int) ($allocation['invoice_id'] ?? 0);
            $amount = $this->money->money($allocation['amount'] ?? 0);
            $adjustment = $this->money->money($allocation['settlement_adjustment'] ?? 0);
            if (bccomp($amount, '0', 2) < 0 || bccomp($adjustment, '0', 2) < 0) {
                throw new BillingException('Allocation and kasar cannot be negative.');
            }
            if (bccomp(bcadd($amount, $adjustment, 2), '0', 2) <= 0) {
                throw new BillingException('Allocation amount or kasar must be greater than zero.');
            }
            if ($invoiceId < 1) {
                throw new BillingException('Allocation invoice is required.');
            }
            if (isset($grouped[$invoiceId])) {
                $grouped[$invoiceId]['amount'] = bcadd($grouped[$invoiceId]['amount'], $amount, 2);
                $grouped[$invoiceId]['settlement_adjustment'] = bcadd($grouped[$invoiceId]['settlement_adjustment'], $adjustment, 2);
            } else {
                $grouped[$invoiceId] = ['amount' => $amount, 'settlement_adjustment' => $adjustment];
            }
        }

        ksort($grouped);
        $newTotal = array_reduce($grouped, fn (string $carry, array $value) => bcadd($carry, $value['amount'], 2), '0.00');
        $alreadyAllocated = (string) PaymentAllocation::query()->where('payment_id', $payment->id)->sum('amount');
        if (bccomp(bcadd($alreadyAllocated, $newTotal, 2), (string) $payment->amount, 2) > 0) {
            throw new BillingException('Allocations exceed the payment amount.');
        }

        foreach ($grouped as $invoiceId => $allocation) {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoiceId);
            if ((int) $invoice->customer_id !== (int) $payment->customer_id) {
                throw new BillingException('A payment can only be allocated to its customer’s invoices.');
            }
            if ($invoice->status !== Invoice::STATUS_ISSUED) {
                throw new BillingException('Payments can only be allocated to issued invoices.');
            }

            $settled = PaymentAllocation::query()
                ->where('invoice_id', $invoice->id)
                ->whereHas('payment', fn (Builder $query) => $query->posted())
                ->selectRaw('COALESCE(SUM(amount), 0) as paid, COALESCE(SUM(settlement_adjustment), 0) as adjusted')
                ->first();
            $outstanding = bcsub(
                bcsub((string) $invoice->grand_total, (string) $settled->paid, 2),
                (string) $settled->adjusted,
                2,
            );
            $newSettlement = bcadd($allocation['amount'], $allocation['settlement_adjustment'], 2);
            if (bccomp($newSettlement, $outstanding, 2) > 0) {
                throw new BillingException("Allocation plus kasar exceeds outstanding amount for invoice {$invoice->invoice_number}.");
            }

            $existing = PaymentAllocation::query()
                ->where('payment_id', $payment->id)
                ->where('invoice_id', $invoice->id)
                ->lockForUpdate()
                ->first();
            if ($existing) {
                $existing->update([
                    'amount' => bcadd((string) $existing->amount, $allocation['amount'], 2),
                    'settlement_adjustment' => bcadd((string) $existing->settlement_adjustment, $allocation['settlement_adjustment'], 2),
                ]);
            } else {
                PaymentAllocation::query()->create([
                    'payment_id' => $payment->id,
                    'invoice_id' => $invoice->id,
                    'amount' => $allocation['amount'],
                    'settlement_adjustment' => $allocation['settlement_adjustment'],
                ]);
            }
        }
    }
}
