<?php

namespace Tests\Feature;

use App\Exceptions\BillingException;
use App\Exceptions\DuplicateCustomerException;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Services\CustomerService;
use App\Services\DashboardService;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use Database\Seeders\BalmukundDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Tests\TestCase;

class BillingFoundationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('billing.duplicate_mobile_policy', 'reject');
        config()->set('billing.allow_unapplied_advances', true);
        config()->set('billing.tax_enabled', false);
        $this->admin = User::factory()->admin()->create();
    }

    public function test_mixed_metal_invoice_totals_and_inline_customer_creation_are_server_calculated(): void
    {
        $invoice = app(InvoiceService::class)->create([
            'customer' => ['name_en' => 'Inline Customer', 'name_gu' => 'ગ્રાહક', 'mobile' => '+91 98765-43210'],
            'items' => [
                ['item_name' => 'Ring', 'metal_type' => 'gold', 'purity' => '22K/916', 'quantity' => 1, 'weight_grams' => '5.250', 'rate_per_gram' => '6500', 'pricing_type' => 'weight'],
                ['item_name' => 'Earrings', 'metal_type' => 'gold', 'purity' => '18K', 'quantity' => 1, 'weight_grams' => '7.100', 'rate_per_gram' => '6450', 'pricing_type' => 'weight'],
                ['item_name' => 'Payal', 'metal_type' => 'silver', 'purity' => '925', 'quantity' => 2, 'weight_grams' => '0', 'pricing_type' => 'piece', 'tag_price' => '5100'],
            ],
            'charges' => [['charge_name' => '916 Hallmark Fee', 'charge_type' => 'hallmark', 'amount' => '900']],
            'discount_total' => '520',
        ], $this->admin);

        $this->assertSame('90120.00', $invoice->subtotal);
        $this->assertSame('900.00', $invoice->charges_total);
        $this->assertSame('90500.00', $invoice->grand_total);
        $this->assertCount(3, $invoice->items);
        $this->assertSame('9876543210', $invoice->customer->normalized_mobile);
        $this->assertDatabaseCount('audit_logs', 2);
    }

    public function test_optional_charges_create_no_placeholder_rows(): void
    {
        $invoice = $this->invoiceFor(Customer::factory()->create(), '1000');

        $this->assertSame('0.00', $invoice->charges_total);
        $this->assertDatabaseMissing('invoice_charges', ['invoice_id' => $invoice->id]);
    }

    public function test_duplicate_normalized_mobile_is_rejected_by_default(): void
    {
        $service = app(CustomerService::class);
        $service->create(['name_en' => 'First', 'mobile' => '+91 99887 76655']);

        $this->expectException(DuplicateCustomerException::class);
        $service->create(['name_en' => 'Second', 'mobile' => '9988776655']);
    }

    public function test_one_payment_can_cover_multiple_invoices_and_keep_an_explicit_advance(): void
    {
        $customer = Customer::factory()->create();
        $first = $this->invoiceFor($customer, '1000');
        $second = $this->invoiceFor($customer, '2000');

        $payment = app(PaymentService::class)->record([
            'customer_id' => $customer->id,
            'amount' => '3500',
            'payment_method' => 'upi',
            'idempotency_key' => (string) Str::uuid(),
            'allocations' => [
                ['invoice_id' => $first->id, 'amount' => '1000'],
                ['invoice_id' => $second->id, 'amount' => '2000'],
            ],
        ], $this->admin);

        $this->assertSame('3000', $payment->appliedAmount());
        $this->assertSame('500.00', $payment->unappliedAmount());
        $this->assertSame('0.00', $first->fresh()->outstanding());
        $this->assertSame('0.00', $second->fresh()->outstanding());
    }

    public function test_overpayment_is_rejected_and_the_whole_payment_rolls_back(): void
    {
        $customer = Customer::factory()->create();
        $invoice = $this->invoiceFor($customer, '1000');

        try {
            app(PaymentService::class)->record([
                'customer_id' => $customer->id,
                'amount' => '1200',
                'payment_method' => 'cash',
                'allocations' => [['invoice_id' => $invoice->id, 'amount' => '1200']],
            ], $this->admin);
            $this->fail('Expected overpayment rejection.');
        } catch (BillingException $exception) {
            $this->assertStringContainsString('outstanding', $exception->getMessage());
        }

        $this->assertDatabaseCount('payments', 0);
        $this->assertSame('1000.00', $invoice->fresh()->outstanding());
    }

    public function test_later_allocation_reversal_ledger_and_dashboard_balances_are_consistent(): void
    {
        $customer = Customer::factory()->create();
        $invoice = $this->invoiceFor($customer, '1500');
        $service = app(PaymentService::class);
        $payment = $service->record([
            'customer_id' => $customer->id,
            'amount' => '1000',
            'payment_method' => 'cash',
        ], $this->admin);
        $service->allocate($payment, [['invoice_id' => $invoice->id, 'amount' => '600']], $this->admin);

        $pastBill = Invoice::query()->issued()->withPaymentSummary()->findOrFail($invoice->id);
        $this->assertSame('600', (string) $pastBill->paid_total);
        $this->assertSame('900.00', $invoice->fresh()->outstanding());
        $this->assertSame('400.00', $payment->fresh()->unappliedAmount());
        $this->assertSame('900.00', app(DashboardService::class)->totals()['outstanding']);

        $service->reverse($payment, 'Entry mistake', $this->admin);
        $this->assertSame('1500.00', $invoice->fresh()->outstanding());
        $this->assertSame('0.00', app(DashboardService::class)->totals()['received']);
        $this->assertDatabaseCount('payments', 2);
    }

    public function test_document_sequences_are_unique_and_customer_access_is_isolated(): void
    {
        $login = User::factory()->create();
        $customer = Customer::factory()->create(['user_id' => $login->id]);
        $otherLogin = User::factory()->create();
        $first = $this->invoiceFor($customer, '1000');
        $second = $this->invoiceFor($customer, '1000');

        $this->assertNotSame($first->invoice_number, $second->invoice_number);
        $this->assertTrue(Gate::forUser($login)->allows('view', $first));
        $this->assertFalse(Gate::forUser($otherLogin)->allows('view', $first));
        $this->assertTrue(Gate::forUser($this->admin)->allows('view', $first));
    }

    public function test_allocated_invoice_cannot_be_voided_until_payment_is_resolved(): void
    {
        $customer = Customer::factory()->create();
        $invoice = $this->invoiceFor($customer, '1000');
        app(PaymentService::class)->record([
            'customer_id' => $customer->id,
            'amount' => '500',
            'payment_method' => 'cash',
            'allocations' => [['invoice_id' => $invoice->id, 'amount' => '500']],
        ], $this->admin);

        $this->expectException(BillingException::class);
        app(InvoiceService::class)->void($invoice, 'Incorrect invoice', $this->admin);
    }

    public function test_demo_seeder_builds_mixed_invoice_and_three_partial_payments(): void
    {
        $this->seed(BalmukundDemoSeeder::class);

        $invoice = Invoice::query()->where('notes', 'DEMO DATA')->with('items')->firstOrFail();
        $this->assertCount(3, $invoice->items);
        $this->assertSame(2, $invoice->items->where('metal_type', 'gold')->count());
        $this->assertSame(1, $invoice->items->where('metal_type', 'silver')->count());
        $this->assertSame('94000.00', $invoice->grand_total);
        $this->assertSame('39000.00', $invoice->outstanding());
        $this->assertSame(3, Payment::query()->where('notes', 'DEMO DATA')->count());
    }

    private function invoiceFor(Customer $customer, string $price): Invoice
    {
        return app(InvoiceService::class)->create([
            'customer_id' => $customer->id,
            'items' => [[
                'item_name' => 'Test Item', 'metal_type' => 'gold', 'purity' => '22K/916',
                'quantity' => 1, 'weight_grams' => 0, 'pricing_type' => 'fixed', 'tag_price' => $price,
            ]],
        ], $this->admin);
    }
}
