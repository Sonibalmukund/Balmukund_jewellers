<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PurchaseItem extends Model
{
    protected $fillable = ['purchase_id', 'catalog_item_id', 'item_name', 'metal_type', 'purity', 'quantity', 'gross_weight_grams', 'net_weight_grams', 'rate_per_gram', 'unit_price', 'making_charge', 'other_charge', 'line_total', 'position'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'gross_weight_grams' => 'decimal:3', 'net_weight_grams' => 'decimal:3', 'rate_per_gram' => 'decimal:2', 'unit_price' => 'decimal:2', 'making_charge' => 'decimal:2', 'other_charge' => 'decimal:2', 'line_total' => 'decimal:2'];
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function catalogItem(): BelongsTo
    {
        return $this->belongsTo(CatalogItem::class);
    }

    public function lot(): HasOne
    {
        return $this->hasOne(InventoryLot::class);
    }
}
