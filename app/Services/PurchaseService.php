<?php

namespace App\Services;

use App\Exceptions\BillingException;
use App\Models\Purchase;
use App\Models\User;
use App\Models\VendorPayment;
use Illuminate\Support\Facades\DB;

class PurchaseService
{
    public function __construct(private readonly DocumentNumberGenerator $numbers, private readonly AuditLogger $audit) {}

    public function create(array $data, User $actor): Purchase
    {
        return DB::transaction(function () use ($data, $actor): Purchase {
            $items = $data['items'] ?? [];
            if ($items === []) {
                throw new BillingException('Add at least one purchase item.');
            }

            $calculated = [];
            $subtotal = 0.0;
            foreach ($items as $position => $item) {
                $quantity = max(1, (int) ($item['quantity'] ?? 1));
                $netWeight = (float) ($item['net_weight_grams'] ?? 0);
                $rate = (float) ($item['rate_per_gram'] ?? 0);
                $unitPrice = (float) ($item['unit_price'] ?? 0);
                $base = $netWeight > 0 && $rate > 0 ? $netWeight * $rate : $quantity * $unitPrice;
                $lineTotal = round($base + (float) ($item['making_charge'] ?? 0) + (float) ($item['other_charge'] ?? 0), 2);
                if ($lineTotal <= 0) {
                    throw new BillingException('Every purchase item requires a positive value.');
                }
                $subtotal += $lineTotal;
                $calculated[] = [...$item, 'quantity' => $quantity, 'line_total' => $lineTotal, 'position' => $position];
            }

            $charges = round((float) ($data['charges_total'] ?? 0), 2);
            $tax = round((float) ($data['tax_total'] ?? 0), 2);
            $grandTotal = round($subtotal + $charges + $tax, 2);
            $purchase = Purchase::query()->create([
                'vendor_id' => $data['vendor_id'],
                'purchase_number' => $this->numbers->next('purchase', 'PUR'),
                'vendor_invoice_number' => $data['vendor_invoice_number'] ?? null,
                'purchase_date' => $data['purchase_date'],
                'subtotal' => $subtotal,
                'charges_total' => $charges,
                'tax_total' => $tax,
                'grand_total' => $grandTotal,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            $overhead = $charges + $tax;
            foreach ($calculated as $item) {
                $purchaseItem = $purchase->items()->create($item);
                $allocatedOverhead = $subtotal > 0 ? round($overhead * ((float) $item['line_total'] / $subtotal), 2) : 0;
                $purchaseItem->lot()->create([
                    'quantity_received' => $item['quantity'],
                    'quantity_available' => $item['quantity'],
                    'weight_received' => $item['net_weight_grams'] ?? 0,
                    'weight_available' => $item['net_weight_grams'] ?? 0,
                    'cost_total' => round((float) $item['line_total'] + $allocatedOverhead, 2),
                ]);
            }

            $this->audit->record('purchase.created', $purchase, $actor, null, $purchase->toArray());

            return $purchase->load(['vendor', 'items.lot']);
        });
    }

    public function pay(Purchase $purchase, array $data, User $actor): VendorPayment
    {
        return DB::transaction(function () use ($purchase, $data, $actor): VendorPayment {
            $locked = Purchase::query()->lockForUpdate()->findOrFail($purchase->id);
            $amount = round((float) $data['amount'], 2);
            if ($amount <= 0 || bccomp((string) $amount, $locked->outstanding(), 2) > 0) {
                throw new BillingException('Vendor payment cannot exceed this purchase balance.');
            }
            $payment = VendorPayment::query()->create([
                'vendor_id' => $locked->vendor_id,
                'purchase_id' => $locked->id,
                'payment_number' => $this->numbers->next('vendor_payment', 'VPY'),
                'amount' => $amount,
                'payment_method' => $data['payment_method'],
                'transaction_reference' => $data['transaction_reference'] ?? null,
                'paid_at' => $data['paid_at'] ?? now(),
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ]);
            $this->audit->record('vendor_payment.created', $payment, $actor, null, $payment->toArray());

            return $payment;
        });
    }
}
