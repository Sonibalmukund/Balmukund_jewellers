<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItemCostAllocation extends Model
{
    protected $fillable = ['invoice_item_id', 'inventory_lot_id', 'quantity', 'weight_grams', 'cost_amount'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'weight_grams' => 'decimal:3', 'cost_amount' => 'decimal:2'];
    }

    public function invoiceItem(): BelongsTo
    {
        return $this->belongsTo(InvoiceItem::class);
    }

    public function inventoryLot(): BelongsTo
    {
        return $this->belongsTo(InventoryLot::class);
    }
}
