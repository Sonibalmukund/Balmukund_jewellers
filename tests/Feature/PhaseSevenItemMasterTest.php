<?php

namespace Tests\Feature;

use App\Models\CatalogItem;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhaseSevenItemMasterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('billing.tax_enabled', false);
        $this->admin = User::factory()->admin()->create();
    }

    public function test_item_form_provides_voice_entry_for_names_category_and_description(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.items.create'))
            ->assertOk()
            ->assertSee('data-voice-target="#name_en"', false)
            ->assertSee('data-voice-target="#name_gu"', false)
            ->assertSee('data-voice-target="#category"', false)
            ->assertSee('data-voice-target="#description"', false);
    }

    public function test_admin_can_create_filter_update_and_remove_catalogue_items(): void
    {
        $this->actingAs($this->admin)->post(route('admin.items.store'), [
            'name_en' => 'Gold Bridal Ring',
            'name_gu' => 'સોનાની વીંટી',
            'metal_type' => 'gold',
            'category' => 'Ring',
            'default_purity' => '22K/916',
            'pricing_type' => 'weight',
            'default_rate_per_gram' => '6700',
            'is_active' => '1',
            'sort_order' => 2,
        ])->assertRedirect();

        $item = CatalogItem::query()->firstOrFail();
        $this->assertStringStartsWith('ITM-', $item->sku);
        $this->assertTrue($item->is_active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'catalog_item.created']);

        CatalogItem::query()->create([
            'sku' => 'SILVER-001',
            'name_en' => 'Silver Payal',
            'metal_type' => 'silver',
            'default_purity' => '925',
            'pricing_type' => 'weight',
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.items.index', ['metal_type' => 'gold', 'status' => 'active']))
            ->assertOk()
            ->assertSee('Gold Bridal Ring')
            ->assertDontSee('Silver Payal');

        $this->actingAs($this->admin)->put(route('admin.items.update', $item), [
            'sku' => $item->sku,
            'name_en' => 'Gold Wedding Ring',
            'metal_type' => 'gold',
            'category' => 'Ring',
            'default_purity' => '18K/750',
            'pricing_type' => 'fixed',
            'default_price' => '42000',
            'is_active' => '1',
        ])->assertRedirect(route('admin.items.edit', $item));

        $this->assertDatabaseHas('catalog_items', ['id' => $item->id, 'name_en' => 'Gold Wedding Ring', 'default_price' => 42000]);
        $this->actingAs($this->admin)->delete(route('admin.items.destroy', $item))->assertRedirect(route('admin.items.index'));
        $this->assertSoftDeleted('catalog_items', ['id' => $item->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'catalog_item.updated']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'catalog_item.deleted']);
    }

    public function test_catalogue_image_is_protected_and_can_be_replaced_or_removed(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)->post(route('admin.items.store'), [
            'sku' => 'RING-IMG',
            'name_en' => 'Image Ring',
            'metal_type' => 'gold',
            'default_purity' => '22K/916',
            'pricing_type' => 'weight',
            'is_active' => '1',
            'image' => UploadedFile::fake()->image('ring.jpg', 500, 500),
        ]);

        $item = CatalogItem::query()->firstOrFail();
        $firstPath = $item->image_path;
        Storage::disk('public')->assertExists($firstPath);
        $this->actingAs($this->admin)->get(route('admin.items.preview', $item))->assertOk()->assertHeader('Content-Type', 'image/jpeg');

        $this->actingAs($this->admin)->put(route('admin.items.update', $item), [
            'sku' => $item->sku,
            'name_en' => 'Image Ring',
            'metal_type' => 'gold',
            'default_purity' => '22K/916',
            'pricing_type' => 'weight',
            'is_active' => '1',
            'image' => UploadedFile::fake()->image('replacement.png', 640, 480),
        ])->assertRedirect();

        $item->refresh();
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($item->image_path);

        $replacement = $item->image_path;
        $this->actingAs($this->admin)->put(route('admin.items.update', $item), [
            'sku' => $item->sku,
            'name_en' => 'Image Ring',
            'metal_type' => 'gold',
            'default_purity' => '22K/916',
            'pricing_type' => 'weight',
            'is_active' => '1',
            'remove_image' => '1',
        ])->assertRedirect();
        Storage::disk('public')->assertMissing($replacement);
        $this->assertNull($item->fresh()->image_path);
    }

    public function test_create_bill_filters_catalogue_by_metal_and_preserves_invoice_snapshot(): void
    {
        $gold = CatalogItem::query()->create([
            'sku' => 'GOLD-RING', 'name_en' => 'Catalogue Gold Ring', 'metal_type' => 'gold',
            'default_purity' => '22K/916', 'pricing_type' => 'weight', 'default_rate_per_gram' => 6500, 'is_active' => true,
        ]);
        CatalogItem::query()->create([
            'sku' => 'SILVER-PAYAL', 'name_en' => 'Catalogue Silver Payal', 'metal_type' => 'silver',
            'default_purity' => '925', 'pricing_type' => 'weight', 'default_rate_per_gram' => 90, 'is_active' => true,
        ]);

        $this->actingAs($this->admin)->get(route('admin.invoices.create'))
            ->assertOk()
            ->assertSee('Catalogue Gold Ring')
            ->assertSee('Catalogue Silver Payal')
            ->assertSee('data-add-item="platinum"', false)
            ->assertSee('catalog_item_id', false);

        $customer = Customer::factory()->create();
        $this->actingAs($this->admin)->post(route('admin.invoices.store'), [
            'customer_id' => $customer->id,
            'invoice_date' => today()->format('Y-m-d'),
            'items' => [[
                'catalog_item_id' => $gold->id,
                'item_name' => 'Customer-selected Gold Ring',
                'metal_type' => 'gold',
                'purity' => '22K/916',
                'quantity' => 1,
                'weight_grams' => '5.000',
                'rate_per_gram' => '6500',
                'pricing_type' => 'weight',
            ]],
        ])->assertRedirect();

        $invoiceItem = Invoice::query()->with('items')->firstOrFail()->items->first();
        $this->assertSame($gold->id, $invoiceItem->catalog_item_id);
        $this->assertSame('Customer-selected Gold Ring', $invoiceItem->item_name);
        $this->assertSame('32500.00', $invoiceItem->line_total);

        $gold->update(['name_en' => 'Renamed Master Ring', 'default_purity' => '18K/750']);
        $invoiceItem->refresh();
        $this->assertSame('Customer-selected Gold Ring', $invoiceItem->item_name);
        $this->assertSame('22K/916', $invoiceItem->purity);
    }

    public function test_inactive_or_wrong_metal_catalogue_selection_is_rejected_and_module_is_admin_only(): void
    {
        $item = CatalogItem::query()->create([
            'sku' => 'INACTIVE-001', 'name_en' => 'Inactive Gold Ring', 'metal_type' => 'gold',
            'default_purity' => '22K/916', 'pricing_type' => 'fixed', 'default_price' => 1000, 'is_active' => false,
        ]);
        $customer = Customer::factory()->create();
        $payload = [
            'customer_id' => $customer->id,
            'invoice_date' => today()->format('Y-m-d'),
            'items' => [[
                'catalog_item_id' => $item->id, 'item_name' => 'Invalid selection', 'metal_type' => 'silver',
                'purity' => '925', 'quantity' => 1, 'pricing_type' => 'fixed', 'tag_price' => 1000,
            ]],
        ];

        $this->actingAs($this->admin)->post(route('admin.invoices.store'), $payload)
            ->assertSessionHasErrors('items.0.catalog_item_id');
        $item->update(['is_active' => true]);
        $this->actingAs($this->admin)->post(route('admin.invoices.store'), $payload)
            ->assertSessionHasErrors('items.0.metal_type');
        $this->assertDatabaseCount('invoices', 0);

        $regularUser = User::factory()->create();
        $this->actingAs($regularUser)->get(route('admin.items.index'))->assertForbidden();
        $this->actingAs($regularUser)->post(route('admin.items.store'), [])->assertForbidden();
    }
}
