<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Models\Karigar;
use App\Models\KarigarJob;
use App\Models\RepairJob;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorBill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhaseTwelveOrderWorkshopTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->admin = User::factory()->admin()->create();
    }

    public function test_customer_order_saves_photo_dates_advance_and_silver_without_purity(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs($this->admin)->get(route('admin.customer-orders.create'))
            ->assertOk()->assertSee('data-voice-target="#order_item_name"', false)->assertSee('Reference photo');

        $response = $this->actingAs($this->admin)->post(route('admin.customer-orders.store'), [
            'customer_id' => $customer->id, 'item_name' => 'Silver Payal', 'metal_type' => 'silver', 'purity' => '925',
            'quantity' => 1, 'expected_weight_grams' => '120', 'budget_amount' => '25000', 'advance_amount' => '5000',
            'order_date' => today()->format('Y-m-d'), 'promised_date' => today()->addDays(10)->format('Y-m-d'),
            'description' => 'Peacock design', 'instructions' => 'Keep lightweight', 'photo' => UploadedFile::fake()->image('design.jpg'),
        ]);

        $order = CustomerOrder::query()->firstOrFail();
        $response->assertRedirect(route('admin.customer-orders.show', $order));
        $this->assertNull($order->purity);
        $this->assertEquals(5000, $order->advance_amount);
        Storage::disk('local')->assertExists($order->photo_path);
    }

    public function test_karigar_job_tracks_gold_and_rupees_given_and_returned(): void
    {
        $customer = Customer::factory()->create();
        $order = CustomerOrder::query()->create([
            'order_number' => 'ORD-2026-000001', 'customer_id' => $customer->id, 'item_name' => 'Gold Ring', 'metal_type' => 'gold',
            'purity' => '22K/916', 'quantity' => 1, 'advance_amount' => 0, 'order_date' => today(), 'status' => 'new', 'created_by' => $this->admin->id,
        ]);
        $karigar = Karigar::query()->create(['name' => 'Ramesh Karigar', 'mobile' => '9876543210']);

        $response = $this->actingAs($this->admin)->post(route('admin.karigar-jobs.store'), [
            'karigar_id' => $karigar->id, 'customer_order_id' => $order->id, 'item_name' => 'Gold Ring',
            'work_description' => 'Make ring from design', 'issued_date' => today()->format('Y-m-d'),
            'expected_return_date' => today()->addDays(5)->format('Y-m-d'), 'issue_mode' => 'both',
            'metal_type' => 'gold', 'purity' => '22K/916', 'metal_weight_grams' => '10.500', 'cash_issued' => '2000', 'karigar_charge' => '800',
        ]);
        $job = KarigarJob::query()->firstOrFail();
        $response->assertRedirect(route('admin.karigar-jobs.show', $job));
        $this->assertSame('assigned', $order->fresh()->status);
        $this->assertEquals(10.5, $job->metal_weight_grams);
        $this->assertEquals(2000, $job->cash_issued);

        $this->actingAs($this->admin)->patch(route('admin.karigar-jobs.update', $job), [
            'status' => 'received', 'metal_returned_grams' => '9.900', 'cash_settled' => '2000', 'karigar_charge' => '800',
        ])->assertRedirect();
        $this->assertSame('ready', $order->fresh()->status);
        $this->assertEquals(9.9, $job->fresh()->metal_returned_grams);
    }

    public function test_repair_intake_keeps_before_and_after_photos_and_can_assign_karigar(): void
    {
        $customer = Customer::factory()->create();
        $this->actingAs($this->admin)->post(route('admin.repairs.store'), [
            'customer_id' => $customer->id, 'item_name' => 'Broken chain', 'metal_type' => 'gold', 'received_weight_grams' => '8.250',
            'quantity' => 1, 'received_date' => today()->format('Y-m-d'), 'promised_date' => today()->addDays(3)->format('Y-m-d'),
            'estimated_amount' => '700', 'advance_amount' => '200', 'problem_description' => 'Hook is broken',
            'instructions' => 'Replace hook', 'before_photo' => UploadedFile::fake()->image('before.jpg'),
        ])->assertRedirect();
        $repair = RepairJob::query()->firstOrFail();
        Storage::disk('local')->assertExists($repair->before_photo_path);

        $this->actingAs($this->admin)->patch(route('admin.repairs.update', $repair), [
            'status' => 'ready', 'after_photo' => UploadedFile::fake()->image('after.jpg'),
        ])->assertRedirect();
        $repair->refresh();
        Storage::disk('local')->assertExists($repair->after_photo_path);
        $this->actingAs($this->admin)->get(route('admin.repairs.show', $repair))->assertOk()->assertSee('Assign karigar');
    }

    public function test_vendor_bill_folders_upload_and_verify_original_documents(): void
    {
        $vendor = Vendor::query()->create(['name' => 'ABC Vendor']);
        $response = $this->actingAs($this->admin)->post(route('admin.vendor-bills.store'), [
            'vendor_id' => $vendor->id, 'bill_number' => 'ABC-55', 'bill_date' => today()->format('Y-m-d'),
            'bill_amount' => '45000', 'notes' => 'Gold purchase bill',
            'bill_file' => UploadedFile::fake()->create('abc-55.pdf', 200, 'application/pdf'),
        ]);
        $bill = VendorBill::query()->firstOrFail();
        $response->assertRedirect(route('admin.vendor-bills.show', $bill));
        Storage::disk('local')->assertExists($bill->file_path);

        $this->actingAs($this->admin)->patch(route('admin.vendor-bills.review', $bill), [
            'review_status' => 'issue', 'issue_notes' => 'Weight total does not match.',
        ])->assertRedirect();
        $this->assertSame('issue', $bill->fresh()->review_status);

        $this->actingAs($this->admin)->get(route('admin.vendor-bills.index', ['vendor' => $vendor->id]))
            ->assertOk()->assertSee('ABC Vendor')->assertSee('ABC-55')->assertSee('Issue found');
        $this->actingAs($this->admin)->get(route('admin.vendor-bills.preview', $bill))->assertOk();
    }

    public function test_customer_vendor_and_karigar_selectors_search_and_quick_create(): void
    {
        $this->actingAs($this->admin)->get(route('admin.customer-orders.create'))
            ->assertOk()->assertSee('data-entity-key="customer"', false)->assertSee('Create and select customer');
        $this->actingAs($this->admin)->get(route('admin.repairs.create'))
            ->assertOk()->assertSee('data-entity-key="customer"', false);
        $this->actingAs($this->admin)->get(route('admin.karigar-jobs.create'))
            ->assertOk()->assertSee('data-entity-key="karigar"', false);

        $this->actingAs($this->admin)->postJson(route('admin.karigars.inline.store'), [
            'name' => 'Quick Karigar', 'speciality' => 'Ring work',
        ])->assertCreated()->assertJsonPath('karigar.name', 'Quick Karigar');
        $this->actingAs($this->admin)->getJson(route('admin.karigars.search', ['q' => 'Quick']))
            ->assertOk()->assertJsonPath('data.0.name', 'Quick Karigar');

        $this->actingAs($this->admin)->postJson(route('admin.vendors.inline.store'), ['name' => 'No GST Vendor'])
            ->assertCreated()->assertJsonPath('vendor.name', 'No GST Vendor');
        $this->assertDatabaseHas('vendors', ['name' => 'No GST Vendor', 'gst_number' => null]);
    }

    public function test_vendor_bill_root_is_folder_only_and_folder_contains_its_bills(): void
    {
        $vendor = Vendor::query()->create(['name' => 'Folder Vendor']);
        $other = Vendor::query()->create(['name' => 'Other Vendor']);

        $root = $this->actingAs($this->admin)->get(route('admin.vendor-bills.index'));
        $root->assertOk()->assertSee('Vendor folder')->assertSee('Folder Vendor')->assertDontSee('Recent vendor bills');
        $root->assertSee('data-entity-key="vendor"', false)->assertSee('GST number <span class="optional-label">Optional</span>', false);

        $folder = $this->actingAs($this->admin)->get(route('admin.vendor-bills.index', ['vendor' => $vendor->id]));
        $folder->assertOk()->assertSee('Folder Vendor')->assertDontSee('Other Vendor');
        $folder->assertSee('This vendor folder is empty');
        $this->assertNotSame($vendor->id, $other->id);
    }

    public function test_karigar_job_customer_selection_contains_multiple_orders_for_auto_fill(): void
    {
        $customer = Customer::factory()->create(['name_en' => 'Multiple Order Customer']);
        $first = CustomerOrder::query()->create([
            'order_number' => 'ORD-2026-100001', 'customer_id' => $customer->id, 'item_name' => 'Gold Ring', 'metal_type' => 'gold',
            'purity' => '22K/916', 'quantity' => 1, 'advance_amount' => 0, 'order_date' => today(), 'status' => 'new', 'created_by' => $this->admin->id,
        ]);
        CustomerOrder::query()->create([
            'order_number' => 'ORD-2026-100002', 'customer_id' => $customer->id, 'item_name' => 'Gold Chain', 'metal_type' => 'gold',
            'purity' => '22K/916', 'quantity' => 1, 'advance_amount' => 0, 'order_date' => today(), 'status' => 'new', 'created_by' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)->get(route('admin.karigar-jobs.create', ['order' => $first->id]))
            ->assertOk()->assertSee('Multiple Order Customer')->assertSee('id="linkedOrderSelect"', false)
            ->assertSee('Gold Ring')->assertSee('Gold Chain')->assertSee('window.karigarJobSourceData', false);
    }

    public function test_customer_order_cancellation_requires_reason_and_removes_it_from_assignment(): void
    {
        $customer = Customer::factory()->create();
        $order = CustomerOrder::query()->create([
            'order_number' => 'ORD-2026-200001', 'customer_id' => $customer->id, 'item_name' => 'Pendant', 'metal_type' => 'gold',
            'purity' => '22K/916', 'quantity' => 1, 'advance_amount' => 0, 'order_date' => today(), 'status' => 'new', 'created_by' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)->patch(route('admin.customer-orders.status', $order), ['status' => 'cancelled'])
            ->assertSessionHasErrors('cancellation_reason');
        $this->assertSame('new', $order->fresh()->status);

        $this->actingAs($this->admin)->patch(route('admin.customer-orders.status', $order), [
            'status' => 'cancelled', 'cancellation_reason' => 'Customer changed the design plan.',
        ])->assertRedirect();
        $order->refresh();
        $this->assertSame('cancelled', $order->status);
        $this->assertSame('Customer changed the design plan.', $order->cancellation_reason);
        $this->assertNotNull($order->cancelled_at);

        $this->actingAs($this->admin)->get(route('admin.customer-orders.show', $order))
            ->assertOk()->assertSee('Order cancelled')->assertDontSee('Assign karigar');
        $this->actingAs($this->admin)->get(route('admin.karigar-jobs.create'))
            ->assertOk()->assertDontSee('ORD-2026-200001');
    }
}
