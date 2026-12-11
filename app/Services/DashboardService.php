<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\InventoryLot;
use App\Models\Invoice;
use App\Models\InvoiceItemCostAllocation;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Purchase;
use App\Models\VendorPayment;
use Illuminate\Database\Eloquent\Builder;

class DashboardService
{
    public function totals(): array
    {
        $billed = (string) Invoice::query()->issued()->sum('grand_total');
        $received = (string) Payment::query()->posted()->sum('amount');
        $allocated = (string) PaymentAllocation::query()
            ->whereHas('invoice', fn (Builder $query) => $query->issued())
            ->whereHas('payment', fn (Builder $query) => $query->posted())
            ->sum('amount');
        $adjustments = (string) PaymentAllocation::query()
            ->whereHas('invoice', fn (Builder $query) => $query->issued())
            ->whereHas('payment', fn (Builder $query) => $query->posted())
            ->sum('settlement_adjustment');
        $cogs = (string) InvoiceItemCostAllocation::query()->whereHas('invoiceItem.invoice', fn (Builder $query) => $query->issued())->sum('cost_amount');
        $purchases = (string) Purchase::query()->sum('grand_total');
        $vendorPaid = (string) VendorPayment::query()->sum('amount');
        $inventoryValue = InventoryLot::query()->get()->sum(function (InventoryLot $lot): float {
            if ((float) $lot->weight_received > 0) {
                return (float) $lot->cost_total * ((float) $lot->weight_available / (float) $lot->weight_received);
            }

            return (int) $lot->quantity_received > 0 ? (float) $lot->cost_total * ((int) $lot->quantity_available / (int) $lot->quantity_received) : 0;
        });

        return [
            'customers' => Customer::query()->count(),
            'bills' => Invoice::query()->issued()->count(),
            'billed' => bcadd($billed, '0', 2),
            'received' => bcadd($received, '0', 2),
            'kasar' => bcadd($adjustments, '0', 2),
            'outstanding' => bcsub(bcsub($billed, $allocated, 2), $adjustments, 2),
            'advances' => bcsub($received, $allocated, 2),
            'today_sales' => bcadd((string) Invoice::query()->issued()->whereDate('invoice_date', today())->sum('grand_total'), '0', 2),
            'today_collections' => bcadd((string) Payment::query()->posted()->whereDate('paid_at', today())->sum('amount'), '0', 2),
            'purchases' => bcadd($purchases, '0', 2),
            'vendor_outstanding' => bcsub($purchases, $vendorPaid, 2),
            'inventory_value' => number_format($inventoryValue, 2, '.', ''),
            'gross_profit' => bcsub(bcsub($billed, $cogs, 2), $adjustments, 2),
        ];
    }
}
