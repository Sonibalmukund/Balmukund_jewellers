<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AllocatePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'allocations' => ['required', 'array', 'min:1'],
            'allocations.*.invoice_id' => ['required', 'integer', 'distinct', 'exists:invoices,id'],
            'allocations.*.amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'allocations.*.settlement_adjustment' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                foreach ((array) $this->input('allocations', []) as $index => $allocation) {
                    $total = (float) ($allocation['amount'] ?? 0) + (float) ($allocation['settlement_adjustment'] ?? 0);
                    if ($total <= 0) {
                        $validator->errors()->add("allocations.{$index}.amount", 'Enter an allocation amount or kasar.');
                    }
                }
            },
        ];
    }
}
