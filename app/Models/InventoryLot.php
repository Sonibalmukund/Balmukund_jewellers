<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryLot extends Model
{
    protected $fillable = ['purchase_item_id', 'quantity_received', 'quantity_available', 'weight_received', 'weight_available', 'cost_total'];

    protected function casts(): array
    {
        return ['quantity_received' => 'integer', 'quantity_available' => 'integer', 'weight_received' => 'decimal:3', 'weight_available' => 'decimal:3', 'cost_total' => 'decimal:2'];
    }

    public function purchaseItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseItem::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(InvoiceItemCostAllocation::class);
    }
}
