<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vendor extends Model
{
    protected $fillable = ['name', 'mobile', 'email', 'gst_number', 'address', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(VendorPayment::class);
    }

    public function bills(): HasMany
    {
        return $this->hasMany(VendorBill::class);
    }

    public function scopeWithLedgerTotals(Builder $query): Builder
    {
        return $query->withSum('purchases as purchased_total', 'grand_total')
            ->withSum('payments as paid_total', 'amount');
    }

    public function outstanding(): string
    {
        return bcsub((string) ($this->purchased_total ?? $this->purchases()->sum('grand_total')), (string) ($this->paid_total ?? $this->payments()->sum('amount')), 2);
    }
}
