<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OldGoldExchange extends Model
{
    protected $fillable = ['invoice_id', 'metal_type', 'purity', 'gross_weight_grams', 'deduction_percent', 'net_weight_grams', 'rate_per_gram', 'exchange_value', 'notes'];

    protected function casts(): array
    {
        return ['gross_weight_grams' => 'decimal:3', 'deduction_percent' => 'decimal:2', 'net_weight_grams' => 'decimal:3', 'rate_per_gram' => 'decimal:2', 'exchange_value' => 'decimal:2'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
