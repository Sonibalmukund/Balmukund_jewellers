<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CatalogItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        $itemId = $this->route('item')?->id;

        return [
            'sku' => ['nullable', 'string', 'max:50', Rule::unique('catalog_items', 'sku')->ignore($itemId)],
            'name_en' => ['nullable', 'required_without:name_gu', 'string', 'max:255'],
            'name_gu' => ['nullable', 'required_without:name_en', 'string', 'max:255'],
            'metal_type' => ['required', Rule::in(['gold', 'silver', 'platinum', 'other'])],
            'category' => ['nullable', 'string', 'max:100'],
            'default_purity' => ['required', 'string', 'max:50'],
            'pricing_type' => ['required', Rule::in(['weight', 'fixed', 'tag', 'piece'])],
            'default_rate_per_gram' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'default_price' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'description' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
            'remove_image' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->input('pricing_type') === 'weight'
                    && (float) $this->input('default_rate_per_gram', 0) < 0) {
                    $validator->errors()->add('default_rate_per_gram', 'Default rate cannot be negative.');
                }
                if ($this->input('pricing_type') !== 'weight'
                    && (float) $this->input('default_price', 0) <= 0) {
                    $validator->errors()->add('default_price', 'Enter a default price for fixed, tag, or piece pricing.');
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $values = [];
        foreach (['sku', 'name_en', 'name_gu', 'category', 'default_purity', 'description'] as $field) {
            $value = trim((string) $this->input($field));
            $values[$field] = $value === '' ? null : $value;
        }
        $values['is_active'] = $this->boolean('is_active');
        $values['remove_image'] = $this->boolean('remove_image');
        $values['sort_order'] = $this->filled('sort_order') ? $this->input('sort_order') : 0;
        if ($this->input('metal_type') === 'silver') {
            $values['default_purity'] = 'Silver';
        }
        $this->merge($values);
    }
}
