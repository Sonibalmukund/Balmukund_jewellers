<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseTenHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_pwa_manifest_offline_page_and_service_worker_are_complete(): void
    {
        $manifestPath = public_path('manifest.webmanifest');
        $serviceWorkerPath = public_path('sw.js');
        $offlinePath = public_path('offline.html');

        $this->assertFileExists($manifestPath);
        $this->assertFileExists($serviceWorkerPath);
        $this->assertFileExists($offlinePath);

        $manifest = json_decode((string) file_get_contents($manifestPath), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('/', $manifest['start_url']);
        $this->assertNotEmpty($manifest['icons']);
        $this->assertContains('standalone', $manifest['display_override']);
        $this->assertNotEmpty($manifest['shortcuts']);

        $serviceWorker = (string) file_get_contents($serviceWorkerPath);
        $this->assertStringContainsString("request.mode === 'navigate'", $serviceWorker);
        $this->assertStringContainsString('caches.match(OFFLINE_URL)', $serviceWorker);
        $this->assertStringContainsString('balmukund-static-v2', $serviceWorker);
        $this->assertStringNotContainsString("caches.put('/admin", $serviceWorker);
    }

    public function test_application_and_login_responses_include_security_and_private_cache_headers(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), geolocation=(), microphone=(self)')
            ->assertHeader('Cache-Control', 'no-store, private');

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_main_layouts_advertise_the_installable_application(): void
    {
        $admin = User::factory()->admin()->create();
        $customerUser = User::factory()->create();
        Customer::factory()->create(['user_id' => $customerUser->id]);

        $this->get(route('admin.login'))
            ->assertSee('manifest.webmanifest', false)
            ->assertSee('data-install-app', false)
            ->assertSee('Android · Chrome')
            ->assertSee('iPhone · Safari');
        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertSee('manifest.webmanifest', false)
            ->assertSee('data-install-app', false)
            ->assertSee('id="installAppModal"', false)
            ->assertSee('mobile-web-app-capable', false);
        $this->actingAs($customerUser)->get(route('customer.dashboard'))
            ->assertSee('manifest.webmanifest', false);
    }

    public function test_branded_error_page_is_used_for_missing_routes(): void
    {
        $this->get('/page-that-does-not-exist')
            ->assertNotFound()
            ->assertSee('Page not found')
            ->assertSee('Balmukund Jewellers');
    }
}
