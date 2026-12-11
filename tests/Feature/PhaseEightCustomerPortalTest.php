<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\GalleryFolder;
use App\Models\GalleryImage;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhaseEightCustomerPortalTest extends TestCase
{
    use RefreshDatabase;

    private User $customerUser;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->customerUser = User::factory()->create(['name' => 'Portal Customer']);
        $this->customer = Customer::factory()->create([
            'user_id' => $this->customerUser->id,
            'name_en' => 'Portal Customer',
        ]);
    }

    public function test_customer_dashboard_uses_only_linked_account_totals(): void
    {
        $invoice = Invoice::factory()->for($this->customer)->create(['grand_total' => 39000, 'subtotal' => 39000]);
        $payment = Payment::factory()->for($this->customer)->create(['amount' => 38000]);
        PaymentAllocation::query()->create([
            'payment_id' => $payment->id,
            'invoice_id' => $invoice->id,
            'amount' => 38000,
            'settlement_adjustment' => 1000,
        ]);
        $other = Customer::factory()->create();
        Invoice::factory()->for($other)->create(['invoice_number' => 'OTHER-INVOICE']);

        $this->actingAs($this->customerUser)
            ->get(route('customer.dashboard'))
            ->assertOk()
            ->assertSee('Customer portal')
            ->assertSee($invoice->invoice_number)
            ->assertSee('₹39,000.00')
            ->assertSee('₹1,000.00')
            ->assertDontSee('OTHER-INVOICE');
    }

    public function test_customer_can_view_print_and_download_only_own_invoices(): void
    {
        $invoice = Invoice::factory()->for($this->customer)->create(['invoice_number' => 'PORTAL-INV-001']);
        $otherInvoice = Invoice::factory()->create(['invoice_number' => 'PRIVATE-INV-002']);

        $this->actingAs($this->customerUser)
            ->get(route('customer.invoices.index'))
            ->assertOk()
            ->assertSee('PORTAL-INV-001')
            ->assertDontSee('PRIVATE-INV-002');
        $this->actingAs($this->customerUser)->get(route('customer.invoices.show', $invoice))->assertOk()->assertSee('Download PDF');
        $this->actingAs($this->customerUser)->get(route('customer.invoices.print', $invoice))->assertOk()->assertSee('PORTAL-INV-001');

        $pdf = $this->actingAs($this->customerUser)->get(route('customer.invoices.pdf', $invoice));
        $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());

        $this->actingAs($this->customerUser)->get(route('customer.invoices.show', $otherInvoice))->assertForbidden();
        $this->actingAs($this->customerUser)->get(route('customer.invoices.pdf', $otherInvoice))->assertForbidden();
    }

    public function test_customer_can_view_own_payment_history_receipts_and_allocations(): void
    {
        $invoice = Invoice::factory()->for($this->customer)->create();
        $payment = Payment::factory()->for($this->customer)->create(['receipt_number' => 'PORTAL-RCP-001', 'amount' => 2000]);
        PaymentAllocation::query()->create([
            'payment_id' => $payment->id,
            'invoice_id' => $invoice->id,
            'amount' => 2000,
            'settlement_adjustment' => 0,
        ]);
        $otherPayment = Payment::factory()->create(['receipt_number' => 'PRIVATE-RCP-002']);

        $this->actingAs($this->customerUser)
            ->get(route('customer.payments.index'))
            ->assertOk()
            ->assertSee('PORTAL-RCP-001')
            ->assertDontSee('PRIVATE-RCP-002');
        $this->actingAs($this->customerUser)
            ->get(route('customer.payments.show', $payment))
            ->assertOk()
            ->assertSee($invoice->invoice_number)
            ->assertSee('₹2,000.00');
        $this->actingAs($this->customerUser)->get(route('customer.payments.print', $payment))->assertOk()->assertSee('PORTAL-RCP-001');
        $this->actingAs($this->customerUser)->get(route('customer.payments.show', $otherPayment))->assertForbidden();
    }

    public function test_customer_can_browse_gallery_without_management_controls(): void
    {
        Storage::fake('public');
        $folder = GalleryFolder::query()->create(['name' => 'Customer Rings', 'slug' => 'customer-rings']);
        Storage::disk('public')->put('gallery/customer-ring.jpg', 'image');
        $image = GalleryImage::query()->create([
            'folder_id' => $folder->id,
            'title' => 'Gold Customer Ring',
            'storage_disk' => 'public',
            'image_path' => 'gallery/customer-ring.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 5,
        ]);

        $this->actingAs($this->customerUser)
            ->get(route('customer.gallery.index'))
            ->assertOk()
            ->assertSee('Customer Rings')
            ->assertDontSee('Upload images');
        $this->actingAs($this->customerUser)
            ->get(route('customer.gallery.index', ['folder' => $folder->id]))
            ->assertOk()
            ->assertSee('Gold Customer Ring');
        $this->actingAs($this->customerUser)
            ->get(route('customer.gallery.images.preview', $image))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_customer_portal_rejects_admins_unlinked_customers_and_guests(): void
    {
        $admin = User::factory()->admin()->create();
        $unlinked = User::factory()->create();

        $this->actingAs($admin)->get(route('customer.dashboard'))->assertForbidden();
        $this->actingAs($unlinked)->get(route('customer.dashboard'))->assertForbidden();
        $this->actingAs($unlinked)->get(route('customer.invoices.index'))->assertForbidden();
        $this->actingAs($unlinked)->get(route('customer.payments.index'))->assertForbidden();
        $this->actingAs($unlinked)->get(route('customer.gallery.index'))->assertForbidden();
        auth()->logout();
        $this->get(route('customer.dashboard'))->assertRedirect(route('customer.login'));
    }
}
