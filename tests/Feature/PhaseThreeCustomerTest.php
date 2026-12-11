<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseThreeCustomerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('billing.duplicate_mobile_policy', 'reject');
        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_can_create_bilingual_customer_with_normalized_mobile_and_audit_log(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.customers.store'), [
            'name_en' => 'Jay Patel',
            'name_gu' => 'જય પટેલ',
            'mobile' => '+91 98765 43210',
            'email' => 'jay@example.test',
            'address_en' => 'Rajkot, Gujarat',
            'address_gu' => 'રાજકોટ, ગુજરાત',
        ]);

        $customer = Customer::query()->where('normalized_mobile', '9876543210')->firstOrFail();
        $response->assertRedirect(route('admin.customers.show', $customer));
        $this->assertSame('જય પટેલ', $customer->display_name);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $this->admin->id,
            'action' => 'customer.created',
            'entity_id' => (string) $customer->id,
        ]);
    }

    public function test_duplicate_mobile_is_rejected_in_form_and_duplicate_endpoint_identifies_existing_customer(): void
    {
        $existing = Customer::factory()->create([
            'name_en' => 'Existing Customer',
            'mobile' => '99887 76655',
            'normalized_mobile' => '9988776655',
        ]);

        $this->actingAs($this->admin)
            ->getJson(route('admin.customers.duplicates', ['mobile' => '+91 99887 76655']))
            ->assertOk()
            ->assertJsonPath('duplicate', true)
            ->assertJsonPath('policy', 'reject')
            ->assertJsonPath('matches.0.id', $existing->id);

        $this->actingAs($this->admin)
            ->from(route('admin.customers.create'))
            ->post(route('admin.customers.store'), [
                'name_en' => 'Duplicate Customer',
                'mobile' => '+91-99887-76655',
            ])
            ->assertRedirect(route('admin.customers.create'))
            ->assertSessionHasErrors('mobile');

        $this->assertDatabaseCount('customers', 1);
    }

    public function test_customer_can_keep_own_mobile_on_edit_but_cannot_take_another_customer_mobile(): void
    {
        $first = Customer::factory()->create(['mobile' => '9876543210', 'normalized_mobile' => '9876543210']);
        Customer::factory()->create(['mobile' => '9123456780', 'normalized_mobile' => '9123456780']);

        $this->actingAs($this->admin)
            ->put(route('admin.customers.update', $first), [
                'name_en' => 'Updated Customer',
                'mobile' => '+91 98765 43210',
            ])
            ->assertRedirect(route('admin.customers.show', $first));

        $this->assertSame('Updated Customer', $first->fresh()->name_en);

        $this->actingAs($this->admin)
            ->from(route('admin.customers.edit', $first))
            ->put(route('admin.customers.update', $first), [
                'name_en' => 'Updated Customer',
                'mobile' => '9123456780',
            ])
            ->assertRedirect(route('admin.customers.edit', $first))
            ->assertSessionHasErrors('mobile');

        $this->assertSame('9876543210', $first->fresh()->normalized_mobile);
    }

    public function test_customer_directory_search_pagination_and_balance_aggregates_use_real_records(): void
    {
        Customer::factory()->count(15)->create();
        $customer = Customer::factory()->create([
            'name_en' => 'Balance Search Customer',
            'mobile' => '9000012345',
            'normalized_mobile' => '9000012345',
        ]);
        $invoice = app(InvoiceService::class)->create([
            'customer_id' => $customer->id,
            'items' => [[
                'item_name' => 'Gold Ring', 'metal_type' => 'gold', 'purity' => '22K/916',
                'pricing_type' => 'fixed', 'tag_price' => '5000',
            ]],
        ], $this->admin);
        app(PaymentService::class)->record([
            'customer_id' => $customer->id,
            'amount' => '2000',
            'payment_method' => 'cash',
            'allocations' => [['invoice_id' => $invoice->id, 'amount' => '2000']],
        ], $this->admin);

        $this->actingAs($this->admin)
            ->get(route('admin.customers.index'))
            ->assertOk()
            ->assertViewHas('customers', fn ($customers) => $customers->total() === 16 && $customers->perPage() === 15);

        $this->actingAs($this->admin)
            ->get(route('admin.customers.index', ['search' => '9000012345']))
            ->assertOk()
            ->assertSee('Balance Search Customer')
            ->assertSee('₹2,000.00')
            ->assertSee('₹3,000.00');

        $this->actingAs($this->admin)
            ->get(route('admin.customers.show', $customer))
            ->assertOk()
            ->assertSee($invoice->invoice_number)
            ->assertSee('₹5,000.00')
            ->assertSee('₹3,000.00');
    }

    public function test_customer_lookup_supports_future_inline_billing_selection(): void
    {
        $customer = Customer::factory()->create([
            'name_en' => 'Inline Lookup',
            'name_gu' => 'ઇનલાઇન ગ્રાહક',
            'mobile' => '9090909090',
            'normalized_mobile' => '9090909090',
        ]);

        $this->actingAs($this->admin)
            ->getJson(route('admin.customers.search', ['q' => '9090']))
            ->assertOk()
            ->assertJsonPath('data.0.id', $customer->id)
            ->assertJsonPath('data.0.name_gu', 'ઇનલાઇન ગ્રાહક');
    }

    public function test_non_admin_cannot_access_customer_management(): void
    {
        $customerUser = User::factory()->create();

        $this->actingAs($customerUser)
            ->get(route('admin.customers.index'))
            ->assertForbidden();
    }

    public function test_admin_can_create_customer_portal_credentials_and_customer_can_login(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.customers.store'), [
            'name_en' => 'Portal Customer',
            'mobile' => '9876501234',
            'email' => 'contact@example.test',
            'portal_enabled' => '1',
            'portal_email' => 'portal@example.test',
            'portal_password' => 'customer-pass-123',
        ]);

        $customer = Customer::query()->where('normalized_mobile', '9876501234')->firstOrFail();
        $response->assertRedirect(route('admin.customers.show', $customer));
        $this->assertNotNull($customer->user_id);
        $this->assertDatabaseHas('users', [
            'id' => $customer->user_id,
            'email' => 'portal@example.test',
            'role' => 'customer',
        ]);

        $this->post(route('logout'));
        $this->post(route('customer.login.store'), [
            'email' => 'portal@example.test',
            'password' => 'customer-pass-123',
        ])->assertRedirect(route('customer.dashboard', absolute: false));
    }

    public function test_admin_can_update_or_disable_customer_portal_access(): void
    {
        $portalUser = User::factory()->create([
            'email' => 'old@example.test',
            'password' => 'old-password',
        ]);
        $customer = Customer::factory()->create(['user_id' => $portalUser->id]);

        $this->actingAs($this->admin)->put(route('admin.customers.update', $customer), [
            'name_en' => 'Updated Portal Customer',
            'mobile' => $customer->mobile,
            'portal_enabled' => '1',
            'portal_email' => 'new@example.test',
            'portal_password' => 'new-password',
        ])->assertRedirect(route('admin.customers.show', $customer));

        $this->assertSame('new@example.test', $portalUser->fresh()->email);

        $this->actingAs($this->admin)->put(route('admin.customers.update', $customer), [
            'name_en' => 'Updated Portal Customer',
            'mobile' => $customer->mobile,
        ])->assertRedirect(route('admin.customers.show', $customer));

        $this->assertNull($customer->fresh()->user_id);
    }
}
