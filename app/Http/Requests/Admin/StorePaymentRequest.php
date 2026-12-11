<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
            'payment_method' => ['required', Rule::in(['cash', 'upi', 'bank_transfer', 'card'])],
            'paid_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'transaction_reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'idempotency_key' => ['required', 'uuid'],
            'allocations' => ['nullable', 'array'],
            'allocations.*.invoice_id' => ['required', 'integer', 'distinct', 'exists:invoices,id'],
            'allocations.*.amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'allocations.*.settlement_adjustment' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $allocated = collect($this->input('allocations', []))
                    ->sum(fn (array $allocation): float => (float) ($allocation['amount'] ?? 0));

                if ($allocated > (float) $this->input('amount', 0)) {
                    $validator->errors()->add('allocations', 'Allocated amount cannot exceed the payment amount.');
                }

                if (! config('billing.allow_unapplied_advances') && round($allocated, 2) !== round((float) $this->input('amount', 0), 2)) {
                    $validator->errors()->add('allocations', 'The complete payment must be allocated because advances are disabled.');
                }
            },
        ];
    }
}
