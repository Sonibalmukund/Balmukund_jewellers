<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerOrder extends Model
{
    protected $fillable = ['order_number', 'customer_id', 'item_name', 'metal_type', 'purity', 'quantity', 'expected_weight_grams', 'budget_amount', 'advance_amount', 'order_date', 'promised_date', 'status', 'cancellation_reason', 'cancelled_at', 'cancelled_by', 'description', 'instructions', 'photo_disk', 'photo_path', 'created_by'];

    protected function casts(): array
    {
        return ['order_date' => 'date', 'promised_date' => 'date', 'cancelled_at' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(KarigarJob::class);
    }
}
