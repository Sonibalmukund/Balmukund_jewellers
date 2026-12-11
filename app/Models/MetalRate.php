<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MetalRate extends Model
{
    protected $fillable = ['effective_date', 'metal_type', 'purity', 'sale_rate_per_gram', 'purchase_rate_per_gram', 'created_by'];

    protected function casts(): array
    {
        return ['effective_date' => 'date', 'sale_rate_per_gram' => 'decimal:2', 'purchase_rate_per_gram' => 'decimal:2'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
