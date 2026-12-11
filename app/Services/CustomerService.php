<?php

namespace App\Services;

use App\Exceptions\BillingException;
use App\Exceptions\DuplicateCustomerException;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CustomerService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function create(array $attributes, ?User $actor = null): Customer
    {
        $mobile = trim((string) ($attributes['mobile'] ?? ''));
        $normalized = $this->normalizeMobile($mobile);
        if ($normalized === '' || (! ($attributes['name_en'] ?? null) && ! ($attributes['name_gu'] ?? null))) {
            throw new BillingException('A mobile number and at least one customer name are required.');
        }

        return DB::transaction(function () use ($attributes, $mobile, $normalized, $actor): Customer {
            $this->ensureMobileAllowed($normalized);

            $portal = $this->extractPortalAttributes($attributes);
            $user = $portal['enabled'] ? $this->createPortalUser($attributes, $portal) : null;

            $customer = Customer::query()->create([
                ...$attributes,
                'user_id' => $user?->id,
                'mobile' => $mobile,
                'normalized_mobile' => $normalized,
            ]);

            $this->audit->record('customer.created', $customer, $actor, null, $customer->toArray());

            return $customer;
        });
    }

    public function update(Customer $customer, array $attributes, ?User $actor = null): Customer
    {
        $mobile = trim((string) ($attributes['mobile'] ?? ''));
        $normalized = $this->normalizeMobile($mobile);
        if ($normalized === '' || (! ($attributes['name_en'] ?? null) && ! ($attributes['name_gu'] ?? null))) {
            throw new BillingException('A mobile number and at least one customer name are required.');
        }

        return DB::transaction(function () use ($customer, $attributes, $mobile, $normalized, $actor): Customer {
            $locked = Customer::query()->lockForUpdate()->findOrFail($customer->id);
            $this->ensureMobileAllowed($normalized, $locked->id);
            $before = $locked->toArray();
            $portal = $this->extractPortalAttributes($attributes);
            $portalUser = $locked->user;

            if ($portal['enabled']) {
                if ($portalUser) {
                    $portalUser->update(array_filter([
                        'name' => $attributes['name_en'] ?: ($attributes['name_gu'] ?: $mobile),
                        'email' => $portal['email'],
                        'password' => $portal['password'],
                    ], fn ($value) => $value !== null));
                } else {
                    $portalUser = $this->createPortalUser($attributes, $portal);
                }
            }

            $locked->update([
                ...$attributes,
                'user_id' => $portal['enabled'] ? $portalUser?->id : null,
                'mobile' => $mobile,
                'normalized_mobile' => $normalized,
            ]);
            $this->audit->record('customer.updated', $locked, $actor, $before, $locked->fresh()->toArray());

            return $locked->fresh();
        });
    }

    public function duplicates(string $mobile, ?int $exceptCustomerId = null)
    {
        return Customer::query()
            ->where('normalized_mobile', $this->normalizeMobile($mobile))
            ->when($exceptCustomerId, fn ($query) => $query->whereKeyNot($exceptCustomerId))
            ->get();
    }

    public function normalizeMobile(string $mobile): string
    {
        $digits = preg_replace('/\D+/', '', $mobile) ?? '';
        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        }

        return $digits;
    }

    private function ensureMobileAllowed(string $normalized, ?int $exceptCustomerId = null): void
    {
        $duplicates = Customer::query()
            ->where('normalized_mobile', $normalized)
            ->when($exceptCustomerId, fn ($query) => $query->whereKeyNot($exceptCustomerId))
            ->lockForUpdate()
            ->get();
        $policy = config('billing.duplicate_mobile_policy', 'reject');

        if (! in_array($policy, ['reject', 'warn', 'allow'], true)) {
            throw new BillingException('Invalid duplicate mobile policy.');
        }
        if ($duplicates->isNotEmpty() && $policy === 'reject') {
            throw new DuplicateCustomerException('A customer with this mobile number already exists.');
        }
    }

    /** @return array{enabled: bool, email: ?string, password: ?string} */
    private function extractPortalAttributes(array &$attributes): array
    {
        $portal = [
            'enabled' => (bool) ($attributes['portal_enabled'] ?? false),
            'email' => isset($attributes['portal_email']) ? Str::lower((string) $attributes['portal_email']) : null,
            'password' => $attributes['portal_password'] ?? null,
        ];

        unset($attributes['portal_enabled'], $attributes['portal_email'], $attributes['portal_password']);

        return $portal;
    }

    /** @param array{enabled: bool, email: ?string, password: ?string} $portal */
    private function createPortalUser(array $attributes, array $portal): User
    {
        return User::query()->create([
            'name' => $attributes['name_en'] ?: ($attributes['name_gu'] ?: $attributes['mobile']),
            'email' => $portal['email'],
            'password' => $portal['password'],
            'role' => 'customer',
        ]);
    }
}
