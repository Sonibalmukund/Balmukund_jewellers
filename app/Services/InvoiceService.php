<?php

namespace App\Services;

use App\Exceptions\BillingException;
use App\Models\CatalogItem;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    public function __construct(
        private readonly CustomerService $customers,
        private readonly DocumentNumberGenerator $numbers,
        private readonly MoneyCalculator $money,
        private readonly AuditLogger $audit,
        private readonly InventoryCostService $inventoryCosts,
    ) {}

    public function create(array $data, User $creator): Invoice
    {
        return DB::transaction(function () use ($data, $creator): Invoice {
            $customer = $this->resolveCustomer($data, $creator);
            $items = $data['items'] ?? [];
            if ($items === []) {
                throw new BillingException('An invoice requires at least one item.');
            }

            $calculatedItems = [];
            $subtotal = '0.00';
            foreach ($items as $position => $item) {
                foreach (['item_name', 'metal_type', 'purity', 'pricing_type'] as $field) {
                    if (blank($item[$field] ?? null)) {
                        throw new BillingException("Invoice item {$field} is required.");
                    }
                }
                if (! empty($item['catalog_item_id'])) {
                    $catalogItem = CatalogItem::query()->whereKey($item['catalog_item_id'])->where('is_active', true)->first();
                    if (! $catalogItem || $catalogItem->metal_type !== $item['metal_type']) {
                        throw new BillingException('The selected catalogue item is inactive or belongs to another metal.');
                    }
                }
                $lineTotal = $this->money->lineTotal($item);
                $subtotal = bcadd($subtotal, $lineTotal, 2);
                $calculatedItems[] = [...$item, 'line_total' => $lineTotal, 'position' => $position];
            }

            $charges = [];
            $chargesTotal = '0.00';
            foreach (($data['charges'] ?? []) as $position => $charge) {
                if (blank($charge['charge_name'] ?? null)) {
                    throw new BillingException('Every charge requires a name.');
                }
                $amount = $this->money->money($charge['amount'] ?? 0);
                $this->money->assertPositive($amount, 'Charge amount');
                $chargesTotal = bcadd($chargesTotal, $amount, 2);
                $charges[] = [...$charge, 'amount' => $amount, 'position' => $position];
            }

            $discount = $this->money->money($data['discount_total'] ?? 0);
            $tax = $this->money->money($data['tax_total'] ?? 0);
            if (! config('billing.tax_enabled') && bccomp($tax, '0', 2) !== 0) {
                throw new BillingException('Tax is disabled in billing configuration.');
            }
            $beforeDiscount = bcadd(bcadd($subtotal, $chargesTotal, 2), $tax, 2);
            if (bccomp($discount, '0', 2) < 0 || bccomp($discount, $beforeDiscount, 2) > 0) {
                throw new BillingException('Discount cannot be negative or exceed the invoice total.');
            }
            $oldGold = $data['old_gold_exchange'] ?? [];
            $oldGoldCredit = '0.00';
            $oldGoldNetWeight = 0.0;
            if ((float) ($oldGold['gross_weight_grams'] ?? 0) > 0) {
                $deduction = min(100, max(0, (float) ($oldGold['deduction_percent'] ?? 0)));
                $oldGoldNetWeight = round((float) $oldGold['gross_weight_grams'] * (1 - $deduction / 100), 3);
                $oldGoldCredit = $this->money->money($oldGoldNetWeight * (float) ($oldGold['rate_per_gram'] ?? 0));
            }
            $afterDiscount = bcsub($beforeDiscount, $discount, 2);
            if (bccomp($oldGoldCredit, $afterDiscount, 2) > 0) {
                throw new BillingException('Old gold exchange value cannot exceed the invoice amount.');
            }
            $grandTotal = bcsub($afterDiscount, $oldGoldCredit, 2);
            $status = $data['status'] ?? Invoice::STATUS_ISSUED;
            if (! in_array($status, [Invoice::STATUS_DRAFT, Invoice::STATUS_ISSUED], true)) {
                throw new BillingException('A new invoice must be draft or issued.');
            }

            $invoice = Invoice::query()->create([
                'customer_id' => $customer->id,
                'invoice_number' => $this->numbers->next('invoice', config('billing.invoice_prefix', 'BJ')),
                'invoice_date' => $data['invoice_date'] ?? today(),
                'subtotal' => $subtotal,
                'charges_total' => $chargesTotal,
                'discount_total' => $discount,
                'old_gold_credit' => $oldGoldCredit,
                'tax_total' => $tax,
                'grand_total' => $grandTotal,
                'status' => $status,
                'notes' => $data['notes'] ?? null,
                'issued_at' => $status === Invoice::STATUS_ISSUED ? now() : null,
                'created_by' => $creator->id,
            ]);

            $createdItems = [];
            foreach ($calculatedItems as $item) {
                $createdItems[$item['position']] = $invoice->items()->create([
                    ...$item,
                    'quantity' => $item['quantity'] ?? 1,
                    'weight_grams' => $item['weight_grams'] ?? 0,
                    'rate_per_gram' => $item['rate_per_gram'] ?? null,
                    'tag_price' => $item['tag_price'] ?? null,
                ]);
                if ($status === Invoice::STATUS_ISSUED) {
                    $this->inventoryCosts->allocate($createdItems[$item['position']]);
                }
            }
            foreach ($charges as $charge) {
                $itemPosition = $charge['invoice_item_position'] ?? null;
                $invoice->charges()->create([
                    'invoice_item_id' => $itemPosition === null ? null : ($createdItems[$itemPosition]->id ?? null),
                    'charge_name' => $charge['charge_name'],
                    'charge_type' => $charge['charge_type'] ?? 'other',
                    'amount' => $charge['amount'],
                    'position' => $charge['position'],
                ]);
            }

            if (bccomp($oldGoldCredit, '0', 2) > 0) {
                $invoice->oldGoldExchange()->create([
                    'metal_type' => $oldGold['metal_type'],
                    'purity' => $oldGold['purity'],
                    'gross_weight_grams' => $oldGold['gross_weight_grams'],
                    'deduction_percent' => $oldGold['deduction_percent'] ?? 0,
                    'net_weight_grams' => $oldGoldNetWeight,
                    'rate_per_gram' => $oldGold['rate_per_gram'],
                    'exchange_value' => $oldGoldCredit,
                    'notes' => $oldGold['notes'] ?? null,
                ]);
            }

            $this->audit->record('invoice.created', $invoice, $creator, null, $invoice->toArray());

            return $invoice->load(['customer', 'items.costAllocations', 'charges', 'oldGoldExchange']);
        });
    }

    public function void(Invoice $invoice, string $reason, User $actor): Invoice
    {
        return DB::transaction(function () use ($invoice, $reason, $actor): Invoice {
            $locked = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            if ($locked->status !== Invoice::STATUS_ISSUED || blank($reason)) {
                throw new BillingException('Only an issued invoice can be voided, with a reason.');
            }
            if ($locked->paymentAllocations()->whereHas('payment', fn ($query) => $query->posted())->exists()) {
                throw new BillingException('Reverse or reallocate posted payments before voiding this invoice.');
            }
            $before = $locked->toArray();
            $locked->update(['status' => Invoice::STATUS_VOID, 'voided_at' => now(), 'void_reason' => $reason]);
            $this->audit->record('invoice.voided', $locked, $actor, $before, $locked->fresh()->toArray());

            return $locked->fresh();
        });
    }

    private function resolveCustomer(array $data, User $creator): Customer
    {
        if (isset($data['customer_id'])) {
            return Customer::query()->findOrFail($data['customer_id']);
        }
        if (isset($data['customer'])) {
            return $this->customers->create($data['customer'], $creator);
        }

        throw new BillingException('Select a customer or provide customer details.');
    }
}
