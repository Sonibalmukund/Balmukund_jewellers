<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundationAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_only_sign_in_through_admin_portal(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'secret-password']);

        $this->post(route('customer.login.store'), [
            'email' => $admin->email,
            'password' => 'secret-password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('admin.login.store'), [
            'email' => $admin->email,
            'password' => 'secret-password',
        ])->assertRedirect(route('admin.dashboard', absolute: false));

        $this->assertAuthenticatedAs($admin);
        $this->assertNotNull($admin->fresh()->last_login_at);
        $this->assertNotNull($admin->fresh()->last_login_ip);
    }

    public function test_login_pages_render_for_each_portal(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('data-validation-language="gu"', false)
            ->assertSee('Admin login');

        $this->get(route('customer.login'))
            ->assertOk()
            ->assertSee('Customer login');
    }

    public function test_admin_can_be_onboarded_without_demo_seed_data(): void
    {
        $this->artisan('app:create-admin', [
            '--name' => 'Primary Admin',
            '--email' => 'owner@example.test',
            '--password' => 'secure-pass-123',
        ])->assertSuccessful();

        $this->assertDatabaseHas('users', [
            'name' => 'Primary Admin',
            'email' => 'owner@example.test',
            'role' => 'admin',
        ]);
    }

    public function test_customer_login_requires_a_linked_customer_profile(): void
    {
        $unlinkedUser = User::factory()->create(['password' => 'secret-password']);

        $this->post(route('customer.login.store'), [
            'email' => $unlinkedUser->email,
            'password' => 'secret-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_linked_customer_can_login_and_role_boundaries_return_forbidden(): void
    {
        $customerUser = User::factory()->create(['password' => 'secret-password']);
        Customer::factory()->create(['user_id' => $customerUser->id]);

        $this->post(route('customer.login.store'), [
            'email' => $customerUser->email,
            'password' => 'secret-password',
        ])->assertRedirect(route('customer.dashboard', absolute: false));

        $this->get(route('customer.dashboard'))->assertOk();
        $this->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_guest_is_redirected_to_the_correct_portal_login(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->get(route('customer.dashboard'))->assertRedirect(route('customer.login'));
    }

    public function test_logout_invalidates_the_authenticated_session(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('logout'))
            ->assertRedirect(route('admin.login'));

        $this->assertGuest();
    }
}
