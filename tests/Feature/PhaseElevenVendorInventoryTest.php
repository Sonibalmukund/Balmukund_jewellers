<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\InventoryLot;
use App\Models\Invoice;
use App\Models\InvoiceItemCostAllocation;
use App\Models\MetalRate;
use App\Models\User;
use App\Models\Vendor;
use App\Services\InvoiceService;
use App\Services\PurchaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PhaseElevenVendorInventoryTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_vendor_purchase_creates_stock_and_partial_payment_tracks_due(): void
    {
        $vendor = Vendor::query()->create(['name' => 'Rajkot Gold Supplier', 'mobile' => '9876543210']);
        $purchase = app(PurchaseService::class)->create([
            'vendor_id' => $vendor->id, 'purchase_date' => '2026-11-20', 'charges_total' => '1000',
            'items' => [[
                'item_name' => 'Gold Chain', 'metal_type' => 'gold', 'purity' => '22K/916',
                'quantity' => 1, 'gross_weight_grams' => '10', 'net_weight_grams' => '10',
                'rate_per_gram' => '5000', 'making_charge' => 0, 'other_charge' => 0,
            ]],
        ], $this->admin);

        $this->assertSame('51000.00', $purchase->grand_total);
        $this->assertSame('10.000', $purchase->items->first()->lot->weight_available);
        $this->assertSame('51000.00', $purchase->items->first()->lot->cost_total);

        app(PurchaseService::class)->pay($purchase, ['amount' => '20000', 'payment_method' => 'bank_transfer', 'paid_at' => '2026-11-21'], $this->admin);
        $this->assertSame('31000.00', $purchase->fresh()->outstanding());

        $this->actingAs($this->admin)->get(route('admin.vendors.show', $vendor))
            ->assertOk()->assertSee('₹31,000.00')->assertSee($purchase->purchase_number);
    }

    public function test_sale_consumes_fifo_stock_and_reports_real_gross_earning(): void
    {
        $vendor = Vendor::query()->create(['name' => 'Gold Vendor']);
        app(PurchaseService::class)->create([
            'vendor_id' => $vendor->id, 'purchase_date' => '2026-11-10',
            'items' => [[
                'item_name' => 'Gold Stock', 'metal_type' => 'gold', 'purity' => '22K/916',
                'quantity' => 1, 'net_weight_grams' => '10', 'gross_weight_grams' => '10', 'rate_per_gram' => '5000',
            ]],
        ], $this->admin);
        $customer = Customer::factory()->create();
        $invoice = app(InvoiceService::class)->create([
            'customer_id' => $customer->id, 'invoice_date' => '2026-11-20',
            'items' => [[
                'item_name' => 'Gold Ring', 'metal_type' => 'gold', 'purity' => '22K/916',
                'quantity' => 1, 'weight_grams' => '4', 'rate_per_gram' => '6000', 'pricing_type' => 'weight',
            ]],
        ], $this->admin);

        $this->assertSame('20000.00', InvoiceItemCostAllocation::query()->where('invoice_item_id', $invoice->items->first()->id)->value('cost_amount'));
        $this->assertSame('6.000', InventoryLot::query()->value('weight_available'));
        $this->actingAs($this->admin)->get(route('admin.reports.index', ['from' => '2026-11-01', 'to' => '2026-11-30']))
            ->assertOk()->assertSee('₹4,000.00')->assertSee('Gross earning');
    }

    public function test_old_gold_exchange_is_calculated_and_deducted_from_invoice(): void
    {
        $customer = Customer::factory()->create();
        $invoice = app(InvoiceService::class)->create([
            'customer_id' => $customer->id, 'invoice_date' => '2026-11-20',
            'items' => [[
                'item_name' => 'New Gold Ring', 'metal_type' => 'gold', 'purity' => '22K/916',
                'quantity' => 1, 'weight_grams' => '10', 'rate_per_gram' => '7000', 'pricing_type' => 'weight',
            ]],
            'old_gold_exchange' => ['metal_type' => 'gold', 'purity' => '22K/916', 'gross_weight_grams' => '5', 'deduction_percent' => '10', 'rate_per_gram' => '6000'],
        ], $this->admin);

        $this->assertSame('27000.00', $invoice->old_gold_credit);
        $this->assertSame('43000.00', $invoice->grand_total);
        $this->assertSame('4.500', $invoice->oldGoldExchange->net_weight_grams);
    }

    public function test_daily_rates_feed_billing_and_purchase_forms(): void
    {
        MetalRate::query()->create(['effective_date' => '2026-11-30', 'metal_type' => 'gold', 'purity' => '22K/916', 'sale_rate_per_gram' => '7350', 'purchase_rate_per_gram' => '7000', 'created_by' => $this->admin->id]);

        $this->actingAs($this->admin)->get(route('admin.invoices.create'))
            ->assertOk()->assertSee('7350.00');
        $this->actingAs($this->admin)->get(route('admin.purchases.create'))
            ->assertOk()->assertSee('7000.00');
    }

    public function test_invoice_has_qr_verification_and_secure_whatsapp_pdf_share(): void
    {
        $customer = Customer::factory()->create(['mobile' => '9876543210', 'normalized_mobile' => '9876543210']);
        $invoice = Invoice::factory()->create(['customer_id' => $customer->id]);
        $verificationUrl = URL::temporarySignedRoute('public.invoices.verify', now()->addHour(), ['invoice' => $invoice]);

        $this->get($verificationUrl)->assertOk()->assertSee('Official invoice verified')->assertSee($invoice->invoice_number);
        $this->actingAs($this->admin)->get(route('admin.invoices.show', $invoice))
            ->assertOk()->assertSee('data-qr-value', false)->assertSee('wa.me/919876543210', false)->assertSee('WhatsApp PDF');
        $this->get(route('public.invoices.verify', $invoice))->assertForbidden();
    }

    public function test_vendor_purchase_has_voice_search_and_inline_vendor_creation(): void
    {
        Vendor::query()->create(['name' => 'Shree Silver House', 'mobile' => '9988776655']);

        $this->actingAs($this->admin)->get(route('admin.purchases.create'))
            ->assertOk()
            ->assertSee('data-vendor-search-url', false)
            ->assertSee('data-voice-target="#vendor_search"', false)
            ->assertSee('id="inlineVendorModal"', false);

        $this->actingAs($this->admin)->getJson(route('admin.vendors.search', ['q' => 'Silver']))
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Shree Silver House');

        $this->actingAs($this->admin)->postJson(route('admin.vendors.inline.store'), [
            'name' => 'Quick Vendor',
            'mobile' => '9876501234',
        ])->assertCreated()->assertJsonPath('vendor.name', 'Quick Vendor');

        $this->assertDatabaseHas('vendors', ['name' => 'Quick Vendor']);
    }

    public function test_vendor_form_has_voice_inputs(): void
    {
        $this->actingAs($this->admin)->get(route('admin.vendors.create'))
            ->assertOk()
            ->assertSee('data-voice-target="#name"', false)
            ->assertSee('data-voice-target="#address"', false);
    }

    public function test_silver_purity_is_normalized_across_rates_items_and_purchases(): void
    {
        $this->actingAs($this->admin)->post(route('admin.metal-rates.store'), [
            'effective_date' => today()->format('Y-m-d'),
            'metal_type' => 'silver',
            'purity' => '925',
            'sale_rate_per_gram' => '95',
            'purchase_rate_per_gram' => '90',
        ])->assertRedirect();
        $this->assertDatabaseHas('metal_rates', ['metal_type' => 'silver', 'purity' => 'Silver']);

        $this->actingAs($this->admin)->post(route('admin.items.store'), [
            'name_en' => 'Silver Payal',
            'metal_type' => 'silver',
            'default_purity' => '925',
            'pricing_type' => 'weight',
            'default_rate_per_gram' => '95',
            'is_active' => '1',
        ])->assertRedirect();
        $this->assertDatabaseHas('catalog_items', ['name_en' => 'Silver Payal', 'default_purity' => 'Silver']);

        $vendor = Vendor::query()->create(['name' => 'Silver Vendor']);
        $this->actingAs($this->admin)->post(route('admin.purchases.store'), [
            'vendor_id' => $vendor->id,
            'purchase_date' => today()->format('Y-m-d'),
            'items' => [[
                'item_name' => 'Silver Chain',
                'metal_type' => 'silver',
                'purity' => '925',
                'quantity' => 1,
                'gross_weight_grams' => '10',
                'net_weight_grams' => '10',
                'rate_per_gram' => '90',
                'making_charge' => '0',
                'other_charge' => '0',
            ]],
        ])->assertRedirect();
        $this->assertDatabaseHas('purchase_items', ['metal_type' => 'silver', 'purity' => 'Silver']);

        $this->actingAs($this->admin)->get(route('admin.metal-rates.index'))
            ->assertOk()
            ->assertSee('id="ratePurity"', false)
            ->assertSee("silver: ['Silver']", false);
    }
}
