<?php

namespace App\Models;

use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id', 'name_en', 'name_gu', 'mobile', 'normalized_mobile',
        'email', 'address_en', 'address_gu',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(CustomerOrder::class);
    }

    public function repairs(): HasMany
    {
        return $this->hasMany(RepairJob::class);
    }

    public function invoiceAllocations(): HasManyThrough
    {
        return $this->hasManyThrough(PaymentAllocation::class, Invoice::class);
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        $term = trim($term);
        $like = '%'.$term.'%';
        $digits = preg_replace('/\D+/', '', $term) ?? '';

        return $query->where(function (Builder $query) use ($like, $digits): void {
            $query->where('name_en', 'like', $like)
                ->orWhere('name_gu', 'like', $like)
                ->orWhere('mobile', 'like', $like);

            if ($digits !== '') {
                $query->orWhere('normalized_mobile', 'like', '%'.$digits.'%');
            }
        });
    }

    public function outstandingBalance(): string
    {
        return bcsub(
            bcsub((string) ($this->billed_total ?? 0), (string) ($this->allocated_total ?? 0), 2),
            (string) ($this->settlement_adjustment_total ?? 0),
            2,
        );
    }

    public function advanceBalance(): string
    {
        return bcsub((string) ($this->received_total ?? 0), (string) ($this->allocated_total ?? 0), 2);
    }

    public function scopeWithBalances(Builder $query): Builder
    {
        return $query
            ->withSum(['invoices as billed_total' => fn (Builder $q) => $q->issued()], 'grand_total')
            ->withSum([
                'invoiceAllocations as allocated_total' => fn (Builder $q) => $q
                    ->whereHas('invoice', fn (Builder $invoice) => $invoice->issued())
                    ->whereHas('payment', fn (Builder $payment) => $payment->where('status', Payment::STATUS_POSTED)),
            ], 'amount')
            ->withSum([
                'invoiceAllocations as settlement_adjustment_total' => fn (Builder $q) => $q
                    ->whereHas('invoice', fn (Builder $invoice) => $invoice->issued())
                    ->whereHas('payment', fn (Builder $payment) => $payment->where('status', Payment::STATUS_POSTED)),
            ], 'settlement_adjustment')
            ->withSum(['payments as received_total' => fn (Builder $q) => $q->posted()], 'amount');
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->name_gu ?: ($this->name_en ?: $this->mobile);
    }
}
