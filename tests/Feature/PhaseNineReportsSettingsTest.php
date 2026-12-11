<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Setting;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseNineReportsSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_report_shows_filtered_sales_collections_kasar_and_metal_performance(): void
    {
        $customer = Customer::factory()->create(['name_en' => 'Report Customer']);
        $invoice = app(InvoiceService::class)->create([
            'customer_id' => $customer->id,
            'invoice_date' => '2026-11-10',
            'items' => [[
                'item_name' => 'Gold Ring', 'metal_type' => 'gold', 'purity' => '22K/916',
                'pricing_type' => 'fixed', 'tag_price' => '10000', 'weight_grams' => '5',
            ]],
        ], $this->admin);
        app(PaymentService::class)->record([
            'customer_id' => $customer->id,
            'amount' => '9900',
            'payment_method' => 'cash',
            'paid_at' => '2026-11-12 10:00:00',
            'allocations' => [[
                'invoice_id' => $invoice->id, 'amount' => '9900', 'settlement_adjustment' => '100',
            ]],
        ], $this->admin);

        $this->actingAs($this->admin)
            ->get(route('admin.reports.index', ['from' => '2026-11-01', 'to' => '2026-11-30']))
            ->assertOk()
            ->assertSee('₹10,000.00')
            ->assertSee('₹9,900.00')
            ->assertSee('₹100.00')
            ->assertSee('Gold')
            ->assertSee('Report Customer');

        $this->actingAs($this->admin)
            ->get(route('admin.reports.index', ['from' => '2026-10-01', 'to' => '2026-10-31']))
            ->assertOk()
            ->assertDontSee($invoice->invoice_number);
    }

    public function test_reports_export_utf8_csv_for_invoices_payments_and_outstanding(): void
    {
        $customer = Customer::factory()->create(['name_gu' => 'અહેવાલ ગ્રાહક']);
        $invoice = app(InvoiceService::class)->create([
            'customer_id' => $customer->id,
            'invoice_date' => '2026-11-10',
            'items' => [[
                'item_name' => 'Ring', 'metal_type' => 'gold', 'purity' => '22K/916',
                'pricing_type' => 'fixed', 'tag_price' => '2500',
            ]],
        ], $this->admin);
        app(PaymentService::class)->record([
            'customer_id' => $customer->id, 'amount' => '500', 'payment_method' => 'upi',
            'paid_at' => '2026-11-11 10:00:00',
            'allocations' => [['invoice_id' => $invoice->id, 'amount' => '500']],
        ], $this->admin);

        foreach (['invoices', 'payments', 'outstanding'] as $type) {
            $response = $this->actingAs($this->admin)->get(route('admin.reports.export', [
                'type' => $type, 'from' => '2026-11-01', 'to' => '2026-11-30',
            ]));
            $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
            $this->assertStringContainsString('અહેવાલ ગ્રાહક', $response->streamedContent());
        }
    }

    public function test_admin_can_update_business_settings_and_new_documents_use_saved_prefixes(): void
    {
        $this->actingAs($this->admin)->put(route('admin.settings.update'), [
            'shop_name_en' => 'Balmukund Gold',
            'shop_name_gu' => 'બાલમુકુંદ ગોલ્ડ',
            'owner_name' => 'Rajesh Bhai',
            'owner_mobile' => '9925173005',
            'address' => 'Gujarat',
            'invoice_prefix' => 'BG',
            'receipt_prefix' => 'PAY',
            'allow_advances' => '1',
            'footer_note' => 'Thank you for your business.',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame('BG', Setting::query()->where('key', 'billing.invoice_prefix')->firstOrFail()->value);
        $this->assertDatabaseHas('audit_logs', ['action' => 'setting.updated']);

        $this->actingAs($this->admin)->get(route('admin.settings.index'))
            ->assertOk()->assertSee('Balmukund Gold')->assertSee('BG');

        $customer = Customer::factory()->create();
        $this->actingAs($this->admin)->post(route('admin.invoices.store'), [
            'customer_id' => $customer->id,
            'invoice_date' => '2026-11-20',
            'items' => [[
                'item_name' => 'Gold Ring', 'metal_type' => 'gold', 'purity' => '22K/916',
                'pricing_type' => 'fixed', 'tag_price' => '1000', 'quantity' => 1,
            ]],
        ])->assertRedirect();

        $this->assertDatabaseHas('invoices', ['invoice_number' => 'BG-2026-000001']);
    }

    public function test_reports_and_settings_are_admin_only(): void
    {
        $customerUser = User::factory()->create();
        Customer::factory()->create(['user_id' => $customerUser->id]);

        $this->actingAs($customerUser)->get(route('admin.reports.index'))->assertForbidden();
        $this->actingAs($customerUser)->get(route('admin.settings.index'))->assertForbidden();
    }
}
