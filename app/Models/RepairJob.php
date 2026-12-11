<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RepairJob extends Model
{
    protected $fillable = ['repair_number', 'customer_id', 'item_name', 'metal_type', 'received_weight_grams', 'quantity', 'received_date', 'promised_date', 'estimated_amount', 'advance_amount', 'status', 'problem_description', 'instructions', 'before_photo_disk', 'before_photo_path', 'after_photo_disk', 'after_photo_path', 'created_by'];

    protected function casts(): array
    {
        return ['received_date' => 'date', 'promised_date' => 'date'];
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
