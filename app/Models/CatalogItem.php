<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CatalogItem extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'sku', 'name_en', 'name_gu', 'metal_type', 'category', 'default_purity',
        'pricing_type', 'default_rate_per_gram', 'default_price', 'description',
        'image_disk', 'image_path', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'default_rate_per_gram' => 'decimal:2',
            'default_price' => 'decimal:2',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->name_gu ?: ($this->name_en ?: $this->sku);
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }
}
