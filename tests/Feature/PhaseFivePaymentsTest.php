<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PhaseFivePaymentsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('billing.allow_unapplied_advances', true);
        $this->admin = User::factory()->admin()->create();
    }

    public function test_pending_screen_lists_only_invoices_with_an_outstanding_balance(): void
    {
        $customer = Customer::factory()->create(['name_en' => 'Pending Customer']);
        $unpaid = Invoice::factory()->for($customer)->create(['grand_total' => 2500, 'subtotal' => 2500]);
        $paid = Invoice::factory()->for($customer)->create(['grand_total' => 1000, 'subtotal' => 1000]);
        $payment = Payment::factory()->for($customer)->create(['amount' => 1000, 'received_by' => $this->admin]);
        PaymentAllocation::query()->create(['payment_id' => $payment->id, 'invoice_id' => $paid->id, 'amount' => 1000]);

        $this->actingAs($this->admin)
            ->get(route('admin.payments.pending'))
            ->assertOk()
            ->assertSee($unpaid->invoice_number)
            ->assertDontSee($paid->invoice_number)
            ->assertSee('₹2,500.00')
            ->assertSee('Collect');
    }

    public function test_record_payment_screen_prefills_the_selected_invoice_due(): void
    {
        $customer = Customer::factory()->create();
        $invoice = Invoice::factory()->for($customer)->create(['grand_total' => 3200, 'subtotal' => 3200]);

        $this->actingAs($this->admin)
            ->get(route('admin.payments.create', ['customer' => $customer->id, 'invoice' => $invoice->id]))
            ->assertOk()
            ->assertSee($customer->display_name)
            ->assertSee($invoice->invoice_number)
            ->assertSee('value="3200.00"', false)
            ->assertSee('data-auto-allocation="1"', false)
            ->assertSee('New customer')
            ->assertSee('paymentCustomerModal', false)
            ->assertSee('Issue one receipt and allocate it across one or more outstanding invoices.');
    }

    public function test_payment_can_be_recorded_and_allocated_across_multiple_invoices(): void
    {
        $customer = Customer::factory()->create();
        $first = Invoice::factory()->for($customer)->create(['grand_total' => 1000, 'subtotal' => 1000]);
        $second = Invoice::factory()->for($customer)->create(['grand_total' => 2000, 'subtotal' => 2000]);

        $response = $this->actingAs($this->admin)->post(route('admin.payments.store'), [
            'customer_id' => $customer->id,
            'amount' => '2500',
            'payment_method' => 'upi',
            'paid_at' => today()->format('Y-m-d'),
            'transaction_reference' => 'UPI-PHASE5-01',
            'idempotency_key' => (string) Str::uuid(),
            'allocations' => [
                ['invoice_id' => $first->id, 'amount' => '1000'],
                ['invoice_id' => $second->id, 'amount' => '1200'],
            ],
        ]);

        $payment = Payment::query()->firstOrFail();
        $response->assertRedirect(route('admin.payments.show', $payment));
        $this->assertSame('2200', $payment->appliedAmount());
        $this->assertSame('300.00', $payment->unappliedAmount());
        $this->assertSame('0.00', $first->fresh()->outstanding());
        $this->assertSame('800.00', $second->fresh()->outstanding());
        $this->assertDatabaseHas('audit_logs', ['action' => 'payment.posted', 'entity_id' => $payment->id]);
    }

    public function test_payment_with_blank_allocation_rows_is_recorded_as_an_advance(): void
    {
        $customer = Customer::factory()->create();
        $invoice = Invoice::factory()->for($customer)->create(['grand_total' => 1000, 'subtotal' => 1000]);

        $this->actingAs($this->admin)->post(route('admin.payments.store'), [
            'customer_id' => $customer->id,
            'amount' => '400',
            'payment_method' => 'cash',
            'paid_at' => today()->format('Y-m-d'),
            'idempotency_key' => (string) Str::uuid(),
            'allocations' => [['invoice_id' => $invoice->id, 'amount' => '']],
        ])->assertRedirect();

        $payment = Payment::query()->firstOrFail();
        $this->assertSame('400.00', $payment->unappliedAmount());
        $this->assertDatabaseCount('payment_allocations', 0);
    }

    public function test_customer_can_pay_only_part_of_a_prefilled_pending_amount(): void
    {
        $customer = Customer::factory()->create();
        $invoice = Invoice::factory()->for($customer)->create(['grand_total' => 39000, 'subtotal' => 39000]);

        $this->actingAs($this->admin)->post(route('admin.payments.store'), [
            'customer_id' => $customer->id,
            'amount' => '2000',
            'payment_method' => 'cash',
            'paid_at' => today()->format('Y-m-d'),
            'idempotency_key' => (string) Str::uuid(),
            'allocations' => [['invoice_id' => $invoice->id, 'amount' => '2000', 'settlement_adjustment' => '0']],
        ])->assertRedirect();

        $this->assertSame('37000.00', $invoice->fresh()->outstanding());
        $this->assertSame('2000.00', Payment::query()->firstOrFail()->amount);
    }

    public function test_kasar_settles_invoice_without_inflating_received_money(): void
    {
        $customer = Customer::factory()->create();
        $invoice = Invoice::factory()->for($customer)->create(['grand_total' => 39000, 'subtotal' => 39000]);

        $this->actingAs($this->admin)->post(route('admin.payments.store'), [
            'customer_id' => $customer->id,
            'amount' => '38000',
            'payment_method' => 'cash',
            'paid_at' => today()->format('Y-m-d'),
            'idempotency_key' => (string) Str::uuid(),
            'allocations' => [['invoice_id' => $invoice->id, 'amount' => '38000', 'settlement_adjustment' => '1000']],
        ])->assertRedirect();

        $payment = Payment::query()->firstOrFail();
        $balancedCustomer = Customer::query()->withBalances()->findOrFail($customer->id);
        $this->assertSame('38000.00', $payment->amount);
        $this->assertSame('38000', $payment->appliedAmount());
        $this->assertSame('1000', $payment->adjustmentAmount());
        $this->assertSame('0.00', $payment->unappliedAmount());
        $this->assertSame('0.00', $invoice->fresh()->outstanding());
        $this->assertSame('paid', $invoice->fresh()->paymentStatus());
        $this->assertSame('0.00', $balancedCustomer->outstandingBalance());
        $this->assertSame('0.00', $balancedCustomer->advanceBalance());
        $this->assertSame('38000.00', app(DashboardService::class)->totals()['received']);
        $this->assertSame('1000.00', app(DashboardService::class)->totals()['kasar']);
        $this->assertSame('0.00', app(DashboardService::class)->totals()['outstanding']);
        $this->assertDatabaseHas('payment_allocations', [
            'payment_id' => $payment->id,
            'invoice_id' => $invoice->id,
            'amount' => 38000,
            'settlement_adjustment' => 1000,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.payments.reverse', $payment), ['reason' => 'Settlement correction'])
            ->assertRedirect();

        $this->assertSame('39000.00', $invoice->fresh()->outstanding());
        $this->assertSame('0.00', app(DashboardService::class)->totals()['received']);
        $this->assertSame('0.00', app(DashboardService::class)->totals()['kasar']);
    }

    public function test_payment_rejects_cross_customer_and_excess_allocations_atomically(): void
    {
        $customer = Customer::factory()->create();
        $otherInvoice = Invoice::factory()->create(['grand_total' => 500, 'subtotal' => 500]);

        $this->actingAs($this->admin)
            ->from(route('admin.payments.create', ['customer' => $customer->id]))
            ->post(route('admin.payments.store'), [
                'customer_id' => $customer->id,
                'amount' => '500',
                'payment_method' => 'cash',
                'paid_at' => today()->format('Y-m-d'),
                'idempotency_key' => (string) Str::uuid(),
                'allocations' => [['invoice_id' => $otherInvoice->id, 'amount' => '500']],
            ])
            ->assertSessionHasErrors('payment');

        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('payment_allocations', 0);
    }

    public function test_advances_can_be_allocated_later_from_receipt_detail(): void
    {
        $customer = Customer::factory()->create();
        $invoice = Invoice::factory()->for($customer)->create(['grand_total' => 900, 'subtotal' => 900]);
        $payment = Payment::factory()->for($customer)->create(['amount' => 700, 'received_by' => $this->admin]);

        $this->actingAs($this->admin)
            ->post(route('admin.payments.allocate', $payment), [
                'allocations' => [['invoice_id' => $invoice->id, 'amount' => '600']],
            ])
            ->assertRedirect(route('admin.payments.show', $payment));

        $this->assertSame('100.00', $payment->fresh()->unappliedAmount());
        $this->assertSame('300.00', $invoice->fresh()->outstanding());
        $this->assertDatabaseHas('audit_logs', ['action' => 'payment.allocated', 'entity_id' => $payment->id]);
    }

    public function test_payment_history_filters_and_receipt_detail_show_ledger_data(): void
    {
        $customer = Customer::factory()->create(['name_en' => 'History Search']);
        $invoice = Invoice::factory()->for($customer)->create(['grand_total' => 1400, 'subtotal' => 1400]);
        $payment = Payment::factory()->for($customer)->create([
            'amount' => 500,
            'payment_method' => 'bank_transfer',
            'transaction_reference' => 'BANK-REF-55',
            'received_by' => $this->admin,
        ]);
        PaymentAllocation::query()->create(['payment_id' => $payment->id, 'invoice_id' => $invoice->id, 'amount' => 500]);

        $this->actingAs($this->admin)
            ->get(route('admin.payments.index', ['search' => 'BANK-REF-55', 'method' => 'bank_transfer']))
            ->assertOk()
            ->assertSee($payment->receipt_number)
            ->assertSee('History Search');

        $this->actingAs($this->admin)
            ->get(route('admin.payments.show', $payment))
            ->assertOk()
            ->assertSee($invoice->invoice_number)
            ->assertSee('₹500.00')
            ->assertSee('Bank Transfer');
    }

    public function test_reversal_preserves_both_records_and_restores_invoice_due(): void
    {
        $customer = Customer::factory()->create();
        $invoice = Invoice::factory()->for($customer)->create(['grand_total' => 1000, 'subtotal' => 1000]);
        $payment = Payment::factory()->for($customer)->create(['amount' => 600, 'received_by' => $this->admin]);
        PaymentAllocation::query()->create(['payment_id' => $payment->id, 'invoice_id' => $invoice->id, 'amount' => 600]);

        $this->actingAs($this->admin)
            ->post(route('admin.payments.reverse', $payment), ['reason' => 'Wrong customer receipt'])
            ->assertRedirect(route('admin.payments.show', $payment));

        $this->assertSame(Payment::STATUS_REVERSED, $payment->fresh()->status);
        $this->assertSame('0.00', $payment->fresh()->unappliedAmount());
        $this->assertSame('1000.00', $invoice->fresh()->outstanding());
        $this->assertDatabaseCount('payments', 2);
        $this->assertDatabaseHas('payments', ['reversal_of_id' => $payment->id, 'reversal_reason' => 'Wrong customer receipt']);
    }

    public function test_non_admin_cannot_access_payment_management(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.payments.pending'))
            ->assertForbidden();
    }
}
