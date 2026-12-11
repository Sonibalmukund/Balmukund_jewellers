<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseSixDocumentsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_past_bills_searches_and_filters_payment_status_and_date(): void
    {
        $customer = Customer::factory()->create(['name_en' => 'Archive Customer', 'name_gu' => 'જૂનો ગ્રાહક']);
        $unpaid = Invoice::factory()->for($customer)->create(['invoice_date' => '2026-11-01', 'grand_total' => 3000, 'subtotal' => 3000]);
        $paid = Invoice::factory()->for($customer)->create(['invoice_date' => '2026-11-10', 'grand_total' => 2000, 'subtotal' => 2000]);
        app(PaymentService::class)->record([
            'customer_id' => $customer->id,
            'amount' => 1900,
            'payment_method' => 'cash',
            'allocations' => [['invoice_id' => $paid->id, 'amount' => 1900, 'settlement_adjustment' => 100]],
        ], $this->admin);

        $this->actingAs($this->admin)
            ->get(route('admin.invoices.index', [
                'search' => 'Archive Customer',
                'payment_status' => 'paid',
                'date_from' => '2026-11-05',
                'date_to' => '2026-11-15',
            ]))
            ->assertOk()
            ->assertSee($paid->invoice_number)
            ->assertDontSee($unpaid->invoice_number)
            ->assertSee('₹100.00')
            ->assertSee('Print invoice')
            ->assertSee('Download PDF');
    }

    public function test_invoice_print_and_pdf_include_gujarati_snapshot_totals(): void
    {
        $invoice = $this->invoiceWithGujaratiContent();
        app(PaymentService::class)->record([
            'customer_id' => $invoice->customer_id,
            'amount' => 38000,
            'payment_method' => 'cash',
            'allocations' => [['invoice_id' => $invoice->id, 'amount' => 38000, 'settlement_adjustment' => 1000]],
        ], $this->admin);

        $this->actingAs($this->admin)
            ->get(route('admin.invoices.print', $invoice))
            ->assertOk()
            ->assertSee('દાગીનાનું બિલ')
            ->assertSee('સોનાની વીંટી')
            ->assertSee('₹1,000.00')
            ->assertSee('Rajesh Bhai')
            ->assertSee('9925173005')
            ->assertSee('window.print()', false);

        $response = $this->actingAs($this->admin)->get(route('admin.invoices.pdf', $invoice));
        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'attachment; filename="'.$invoice->invoice_number.'.pdf"');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertGreaterThan(10000, strlen($response->getContent()));
    }

    public function test_payment_receipt_print_and_pdf_show_received_kasar_and_allocation(): void
    {
        $invoice = $this->invoiceWithGujaratiContent();
        $payment = app(PaymentService::class)->record([
            'customer_id' => $invoice->customer_id,
            'amount' => 38000,
            'payment_method' => 'upi',
            'transaction_reference' => 'PHASE6-UPI',
            'allocations' => [['invoice_id' => $invoice->id, 'amount' => 38000, 'settlement_adjustment' => 1000]],
        ], $this->admin);

        $this->actingAs($this->admin)
            ->get(route('admin.payments.print', $payment))
            ->assertOk()
            ->assertSee('ચુકવણીની રસીદ')
            ->assertSee('PHASE6-UPI')
            ->assertSee($invoice->invoice_number)
            ->assertSee('₹1,000.00');

        $this->actingAs($this->admin)
            ->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSee('Print receipt')
            ->assertSee(route('admin.payments.print', $payment), false);

        $response = $this->actingAs($this->admin)->get(route('admin.payments.pdf', $payment));
        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'attachment; filename="'.$payment->receipt_number.'.pdf"');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertGreaterThan(10000, strlen($response->getContent()));
    }

    public function test_non_admin_cannot_access_invoice_archive_or_financial_documents(): void
    {
        $invoice = Invoice::factory()->create();
        $payment = Payment::factory()->create();
        $customerUser = User::factory()->create();

        $this->actingAs($customerUser)->get(route('admin.invoices.index'))->assertForbidden();
        $this->actingAs($customerUser)->get(route('admin.invoices.pdf', $invoice))->assertForbidden();
        $this->actingAs($customerUser)->get(route('admin.payments.pdf', $payment))->assertForbidden();
    }

    private function invoiceWithGujaratiContent(): Invoice
    {
        $customer = Customer::factory()->create([
            'name_en' => 'Gujarati Customer',
            'name_gu' => 'ગુજરાતી ગ્રાહક',
            'address_gu' => 'રાજકોટ, ગુજરાત',
        ]);

        return app(InvoiceService::class)->create([
            'customer_id' => $customer->id,
            'invoice_date' => '2026-11-20',
            'items' => [[
                'item_name' => 'સોનાની વીંટી',
                'metal_type' => 'gold',
                'purity' => '22K/916',
                'quantity' => 1,
                'pricing_type' => 'fixed',
                'tag_price' => 39000,
            ]],
        ], $this->admin);
    }
}
