<?php

namespace App\Http\Requests\Admin;

use App\Models\CatalogItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'invoice_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.catalog_item_id' => ['nullable', 'integer', 'exists:catalog_items,id'],
            'items.*.item_name' => ['required', 'string', 'max:255'],
            'items.*.metal_type' => ['required', Rule::in(['gold', 'silver', 'platinum', 'other'])],
            'items.*.purity' => ['required', 'string', 'max:50'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'items.*.weight_grams' => ['nullable', 'numeric', 'min:0', 'max:999999999.999'],
            'items.*.rate_per_gram' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'items.*.pricing_type' => ['required', Rule::in(['weight', 'fixed', 'tag', 'piece'])],
            'items.*.tag_price' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'charges' => ['nullable', 'array'],
            'charges.*.charge_name' => ['required', 'string', 'max:255'],
            'charges.*.charge_type' => ['required', Rule::in(['hallmark', 'making', 'other'])],
            'charges.*.amount' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
            'discount_total' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'tax_total' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'initial_payment.amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'initial_payment.settlement_adjustment' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'initial_payment.payment_method' => ['nullable', Rule::in(['cash', 'upi', 'bank_transfer', 'card'])],
            'initial_payment.paid_at' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'initial_payment.transaction_reference' => ['nullable', 'string', 'max:255'],
            'old_gold_exchange.metal_type' => ['nullable', Rule::in(['gold', 'silver'])],
            'old_gold_exchange.purity' => ['nullable', 'string', 'max:50'],
            'old_gold_exchange.gross_weight_grams' => ['nullable', 'numeric', 'min:0', 'max:999999999.999'],
            'old_gold_exchange.deduction_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'old_gold_exchange.rate_per_gram' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'old_gold_exchange.notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                foreach ((array) $this->input('items', []) as $index => $item) {
                    if (! empty($item['catalog_item_id'])) {
                        $catalogItem = CatalogItem::query()->find($item['catalog_item_id']);
                        if (! $catalogItem?->is_active) {
                            $validator->errors()->add("items.{$index}.catalog_item_id", 'Select an active catalogue item.');
                        } elseif ($catalogItem->metal_type !== ($item['metal_type'] ?? null)) {
                            $validator->errors()->add("items.{$index}.metal_type", 'The selected item does not belong to this metal.');
                        }
                    }
                    $pricing = $item['pricing_type'] ?? null;
                    if ($pricing === 'weight') {
                        if ((float) ($item['weight_grams'] ?? 0) <= 0) {
                            $validator->errors()->add("items.{$index}.weight_grams", 'Weight must be greater than zero for weight pricing.');
                        }
                        if ((float) ($item['rate_per_gram'] ?? 0) <= 0) {
                            $validator->errors()->add("items.{$index}.rate_per_gram", 'Rate must be greater than zero for weight pricing.');
                        }
                    } elseif (in_array($pricing, ['fixed', 'tag', 'piece'], true) && (float) ($item['tag_price'] ?? 0) <= 0) {
                        $validator->errors()->add("items.{$index}.tag_price", 'Price must be greater than zero for fixed, tag, or piece pricing.');
                    }
                }

                if (! config('billing.tax_enabled') && (float) $this->input('tax_total', 0) !== 0.0) {
                    $validator->errors()->add('tax_total', 'Tax is disabled in billing settings.');
                }

                if ((float) $this->input('initial_payment.amount', 0) > 0 && ! $this->filled('initial_payment.payment_method')) {
                    $validator->errors()->add('initial_payment.payment_method', 'Select a payment method for the initial payment.');
                }
                if ((float) $this->input('initial_payment.settlement_adjustment', 0) > 0 && (float) $this->input('initial_payment.amount', 0) <= 0) {
                    $validator->errors()->add('initial_payment.amount', 'Enter a received amount before adding kasar.');
                }
                if ((float) $this->input('old_gold_exchange.gross_weight_grams', 0) > 0) {
                    foreach (['metal_type', 'purity', 'rate_per_gram'] as $field) {
                        if (! $this->filled("old_gold_exchange.{$field}")) {
                            $validator->errors()->add("old_gold_exchange.{$field}", 'Complete the old gold exchange details.');
                        }
                    }
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $items = collect((array) $this->input('items', []))->map(function (array $item): array {
            if (($item['metal_type'] ?? null) === 'silver') {
                $item['purity'] = 'Silver';
            }

            return $item;
        })->all();

        $this->merge(['items' => $items]);
    }
}
