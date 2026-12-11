<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorBill extends Model
{
    protected $fillable = ['vendor_id', 'purchase_id', 'bill_number', 'bill_date', 'bill_amount', 'review_status', 'notes', 'issue_notes', 'file_disk', 'file_path', 'original_name', 'mime_type', 'verified_by', 'verified_at', 'created_by'];

    protected function casts(): array
    {
        return ['bill_date' => 'date', 'verified_at' => 'datetime'];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }
}
