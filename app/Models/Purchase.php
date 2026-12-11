<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Purchase extends Model
{
    protected $fillable = ['vendor_id', 'purchase_number', 'vendor_invoice_number', 'purchase_date', 'subtotal', 'charges_total', 'tax_total', 'grand_total', 'status', 'notes', 'created_by'];

    protected function casts(): array
    {
        return ['purchase_date' => 'date', 'subtotal' => 'decimal:2', 'charges_total' => 'decimal:2', 'tax_total' => 'decimal:2', 'grand_total' => 'decimal:2'];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class)->orderBy('position');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(VendorPayment::class);
    }

    public function outstanding(): string
    {
        return bcsub((string) $this->grand_total, (string) $this->payments()->sum('amount'), 2);
    }
}
