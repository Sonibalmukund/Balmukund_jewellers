<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceCharge extends Model
{
    protected $fillable = ['invoice_id', 'invoice_item_id', 'charge_name', 'charge_type', 'amount', 'position'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'position' => 'integer'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InvoiceItem::class, 'invoice_item_id');
    }
}
