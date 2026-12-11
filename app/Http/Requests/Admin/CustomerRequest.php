<?php

namespace App\Http\Requests\Admin;

use App\Services\CustomerService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        $customer = $this->route('customer');

        return [
            'name_en' => ['nullable', 'required_without:name_gu', 'string', 'max:255'],
            'name_gu' => ['nullable', 'required_without:name_en', 'string', 'max:255'],
            'mobile' => ['required', 'string', 'max:25'],
            'email' => ['nullable', 'email:rfc', 'max:255'],
            'address_en' => ['nullable', 'string', 'max:2000'],
            'address_gu' => ['nullable', 'string', 'max:2000'],
            'portal_enabled' => ['sometimes', 'boolean'],
            'portal_email' => [
                Rule::requiredIf($this->boolean('portal_enabled')),
                'nullable', 'email:rfc', 'max:255',
                Rule::unique('users', 'email')->ignore($customer?->user_id),
            ],
            'portal_password' => [
                Rule::requiredIf($this->boolean('portal_enabled') && ! $customer?->user_id),
                'nullable', 'string', 'min:8', 'max:255',
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $normalized = app(CustomerService::class)->normalizeMobile((string) $this->input('mobile'));
                if (strlen($normalized) !== 10) {
                    $validator->errors()->add('mobile', 'Enter a valid 10-digit Indian mobile number.');
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $fields = ['name_en', 'name_gu', 'mobile', 'email', 'address_en', 'address_gu', 'portal_email', 'portal_password'];
        $values = [];
        foreach ($fields as $field) {
            $value = trim((string) $this->input($field));
            $values[$field] = $value === '' ? null : $value;
        }
        $this->merge([...$values, 'portal_enabled' => $this->boolean('portal_enabled')]);
    }
}
