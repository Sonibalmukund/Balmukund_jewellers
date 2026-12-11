<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KarigarJob extends Model
{
    protected $fillable = ['job_number', 'karigar_id', 'customer_order_id', 'repair_job_id', 'item_name', 'work_description', 'issued_date', 'expected_return_date', 'issue_mode', 'metal_type', 'purity', 'metal_weight_grams', 'metal_returned_grams', 'cash_issued', 'cash_settled', 'karigar_charge', 'status', 'photo_disk', 'photo_path', 'notes', 'created_by'];

    protected function casts(): array
    {
        return ['issued_date' => 'date', 'expected_return_date' => 'date'];
    }

    public function karigar(): BelongsTo
    {
        return $this->belongsTo(Karigar::class);
    }

    public function customerOrder(): BelongsTo
    {
        return $this->belongsTo(CustomerOrder::class);
    }

    public function repairJob(): BelongsTo
    {
        return $this->belongsTo(RepairJob::class);
    }
}
