<?php

namespace App\Services;

use App\Models\InventoryLot;
use App\Models\InvoiceItem;

class InventoryCostService
{
    public function allocate(InvoiceItem $invoiceItem): string
    {
        $remainingWeight = (float) $invoiceItem->weight_grams;
        $remainingQuantity = (int) $invoiceItem->quantity;
        $useWeight = $remainingWeight > 0;
        $totalCost = 0.0;

        $lots = InventoryLot::query()
            ->whereHas('purchaseItem', function ($query) use ($invoiceItem): void {
                $query->where('metal_type', $invoiceItem->metal_type)->where('purity', $invoiceItem->purity)
                    ->when($invoiceItem->catalog_item_id, fn ($query) => $query->where('catalog_item_id', $invoiceItem->catalog_item_id));
            })
            ->where($useWeight ? 'weight_available' : 'quantity_available', '>', 0)
            ->with('purchaseItem.purchase')
            ->get()->sortBy(fn (InventoryLot $lot) => $lot->purchaseItem->purchase->purchase_date);

        foreach ($lots as $lot) {
            if (($useWeight && $remainingWeight <= 0) || (! $useWeight && $remainingQuantity <= 0)) {
                break;
            }
            $lot = InventoryLot::query()->lockForUpdate()->findOrFail($lot->id);
            if ($useWeight) {
                $taken = min($remainingWeight, (float) $lot->weight_available);
                if ($taken <= 0) {
                    continue;
                }
                $unitCost = (float) $lot->weight_received > 0 ? (float) $lot->cost_total / (float) $lot->weight_received : 0;
                $cost = round($taken * $unitCost, 2);
                $lot->decrement('weight_available', $taken);
                $remainingWeight = round($remainingWeight - $taken, 3);
                $quantity = 0;
                $weight = $taken;
            } else {
                $taken = min($remainingQuantity, (int) $lot->quantity_available);
                if ($taken <= 0) {
                    continue;
                }
                $unitCost = (int) $lot->quantity_received > 0 ? (float) $lot->cost_total / (int) $lot->quantity_received : 0;
                $cost = round($taken * $unitCost, 2);
                $lot->decrement('quantity_available', $taken);
                $remainingQuantity -= $taken;
                $quantity = $taken;
                $weight = 0;
            }
            $invoiceItem->costAllocations()->create(['inventory_lot_id' => $lot->id, 'quantity' => $quantity, 'weight_grams' => $weight, 'cost_amount' => $cost]);
            $totalCost += $cost;
        }

        return number_format($totalCost, 2, '.', '');
    }
}
