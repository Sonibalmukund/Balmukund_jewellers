<?php

namespace App\Models;

use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    public const STATUS_POSTED = 'posted';

    public const STATUS_REVERSED = 'reversed';

    protected $fillable = [
        'customer_id', 'receipt_number', 'amount', 'payment_method', 'transaction_reference',
        'idempotency_key', 'paid_at', 'received_by', 'status', 'reversal_of_id',
        'reversal_reason', 'notes',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'paid_at' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversal_of_id');
    }

    public function reversals(): HasMany
    {
        return $this->hasMany(self::class, 'reversal_of_id');
    }

    public function scopePosted(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_POSTED);
    }

    public function appliedAmount(): string
    {
        return $this->status === self::STATUS_POSTED
            ? (string) $this->allocations()->sum('amount')
            : '0.00';
    }

    public function unappliedAmount(): string
    {
        return $this->status === self::STATUS_POSTED
            ? bcsub((string) $this->amount, $this->appliedAmount(), 2)
            : '0.00';
    }

    public function adjustmentAmount(): string
    {
        return $this->status === self::STATUS_POSTED
            ? (string) $this->allocations()->sum('settlement_adjustment')
            : '0.00';
    }
}
