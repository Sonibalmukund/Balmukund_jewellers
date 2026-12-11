<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InvoiceItem extends Model
{
    protected $fillable = [
        'invoice_id', 'catalog_item_id', 'item_name', 'metal_type', 'purity', 'quantity', 'weight_grams',
        'rate_per_gram', 'pricing_type', 'tag_price', 'line_total', 'position',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer', 'weight_grams' => 'decimal:3',
            'rate_per_gram' => 'decimal:2', 'tag_price' => 'decimal:2',
            'line_total' => 'decimal:2', 'position' => 'integer',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function catalogItem(): BelongsTo
    {
        return $this->belongsTo(CatalogItem::class);
    }

    public function charges(): HasMany
    {
        return $this->hasMany(InvoiceCharge::class);
    }

    public function costAllocations(): HasMany
    {
        return $this->hasMany(InvoiceItemCostAllocation::class);
    }
}
