<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\BalmukundDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseTwoLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_uses_real_aggregates_and_complete_navigation_shell(): void
    {
        $this->seed(BalmukundDemoSeeder::class);
        $admin = User::query()->where('email', 'admin@balmukund.test')->firstOrFail();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertSee('Store overview')
            ->assertSee('₹94,000.00')
            ->assertSee('₹55,000.00')
            ->assertSee('₹39,000.00')
            ->assertSee('Total Kasar')
            ->assertSee('Recent bills')
            ->assertSee('Recent payments')
            ->assertSee('Main menu')
            ->assertSee('Stock &amp; Vendors', false)
            ->assertSee('Records &amp; Masters', false)
            ->assertSee('Reports &amp; Setup', false)
            ->assertSeeInOrder([
                'Dashboard', 'Create Bill', 'Past Bills', 'Customers', 'Pending Payments',
                'Payment History', 'Jewellery Gallery', 'Reports', 'Settings',
            ]);
    }

    public function test_dashboard_contains_accessible_collapsible_and_responsive_structure(): void
    {
        $this->seed(BalmukundDemoSeeder::class);
        $admin = User::query()->where('email', 'admin@balmukund.test')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('id="sidebarCollapse"', false)
            ->assertSee('aria-controls="appSidebar"', false)
            ->assertSee('id="mobileMenuButton"', false)
            ->assertSee('class="mobile-bottom-nav"', false)
            ->assertSee('data-mobile-menu-trigger', false)
            ->assertSeeInOrder(['Home', 'Bill', 'Orders', 'Payments', 'More'])
            ->assertSee('class="table-responsive"', false)
            ->assertSee('Skip to main content');
    }

    public function test_customer_cannot_open_admin_application_shell(): void
    {
        $customerUser = User::factory()->create();

        $this->actingAs($customerUser)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }
}
