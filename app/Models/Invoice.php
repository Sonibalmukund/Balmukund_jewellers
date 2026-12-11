<?php

namespace App\Models;

use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_ISSUED = 'issued';

    public const STATUS_VOID = 'void';

    protected $fillable = [
        'customer_id', 'invoice_number', 'invoice_date', 'subtotal', 'charges_total',
        'discount_total', 'old_gold_credit', 'tax_total', 'grand_total', 'status', 'notes', 'issued_at',
        'voided_at', 'void_reason', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'subtotal' => 'decimal:2',
            'charges_total' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'old_gold_credit' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'issued_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('position');
    }

    public function charges(): HasMany
    {
        return $this->hasMany(InvoiceCharge::class)->orderBy('position');
    }

    public function paymentAllocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function oldGoldExchange(): HasOne
    {
        return $this->hasOne(OldGoldExchange::class);
    }

    public function scopeIssued(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ISSUED);
    }

    public function scopeWithPaymentSummary(Builder $query): Builder
    {
        return $query
            ->withSum([
                'paymentAllocations as paid_total' => fn (Builder $q) => $q
                    ->whereHas('payment', fn (Builder $payment) => $payment->posted()),
            ], 'amount')
            ->withSum([
                'paymentAllocations as settlement_adjustment_total' => fn (Builder $q) => $q
                    ->whereHas('payment', fn (Builder $payment) => $payment->posted()),
            ], 'settlement_adjustment');
    }

    public function paidTotal(): string
    {
        return (string) $this->paymentAllocations()
            ->whereHas('payment', fn (Builder $query) => $query->posted())
            ->sum('amount');
    }

    public function outstanding(): string
    {
        if ($this->status !== self::STATUS_ISSUED) {
            return '0.00';
        }

        return bcsub(bcsub((string) $this->grand_total, $this->paidTotal(), 2), $this->settlementAdjustmentTotal(), 2);
    }

    public function settlementAdjustmentTotal(): string
    {
        return (string) $this->paymentAllocations()
            ->whereHas('payment', fn (Builder $query) => $query->posted())
            ->sum('settlement_adjustment');
    }

    public function paymentStatus(?string $paidTotal = null, ?string $adjustmentTotal = null): string
    {
        if ($this->status === self::STATUS_VOID) {
            return 'void';
        }

        $paid = $paidTotal ?? $this->paidTotal();
        $adjustment = $adjustmentTotal ?? (string) ($this->settlement_adjustment_total ?? $this->settlementAdjustmentTotal());
        $settled = bcadd($paid, $adjustment, 2);
        if (bccomp($settled, '0', 2) <= 0) {
            return 'unpaid';
        }

        return bccomp($settled, (string) $this->grand_total, 2) >= 0 ? 'paid' : 'partial';
    }
}
