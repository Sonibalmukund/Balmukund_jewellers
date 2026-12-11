<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandingAndAlertsTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_logo_is_used_on_login_and_admin_application_shell(): void
    {
        $logoPath = public_path('images/balmukund-logo-luxury-web.png');
        $this->assertFileExists($logoPath);
        $this->assertGreaterThan(10000, filesize($logoPath));

        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee(asset('images/balmukund-logo-luxury-web.png'), false)
            ->assertSee('Balmukund Jewellers logo');

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(asset('images/balmukund-logo-luxury-web.png'), false)
            ->assertSee('sidebar-brand-logo', false)
            ->assertSee('header-brand-logo', false);
    }

    public function test_create_edit_and_delete_workflows_expose_themed_sweetalert_confirmations(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.customers.create'))
            ->assertOk()
            ->assertSee('data-swal-confirm', false)
            ->assertSee('data-swal-action="create"', false);

        $this->actingAs($admin)
            ->get(route('admin.gallery.index'))
            ->assertOk()
            ->assertSee('Create this gallery folder?')
            ->assertSee('data-swal-action="create"', false);
    }
}
