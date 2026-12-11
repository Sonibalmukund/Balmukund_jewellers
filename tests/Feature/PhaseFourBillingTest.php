<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseFourBillingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('billing.tax_enabled', false);
        config()->set('billing.duplicate_mobile_policy', 'reject');
        $this->admin = User::factory()->admin()->create();
    }

    public function test_create_bill_screen_contains_voice_customer_lookup_and_dynamic_item_controls(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.invoices.create'))
            ->assertOk()
            ->assertSee('data-validation-language="gu"', false)
            ->assertSee('Type or speak customer name')
            ->assertSee('data-voice-input', false)
            ->assertSee('invoiceItemTemplate', false)
            ->assertSee('Gold item')
            ->assertSee('Silver item')
            ->assertSee('916 hallmark')
            ->assertSee('Manual fixed')
            ->assertSee('Speak item description')
            ->assertSee('Speak custom charge name')
            ->assertSee('inlineCustomerPrompt', false)
            ->assertSee('Initial payment');
    }

    public function test_manual_fixed_price_keeps_weight_and_rate_as_item_reference(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs($this->admin)->post(route('admin.invoices.store'), [
            'customer_id' => $customer->id,
            'invoice_date' => today()->format('Y-m-d'),
            'items' => [[
                'item_name' => 'Manual Price Ring',
                'metal_type' => 'gold',
                'purity' => '22K/916',
                'quantity' => 1,
                'weight_grams' => '5.250',
                'rate_per_gram' => '6500',
                'pricing_type' => 'fixed',
                'tag_price' => '33000',
            ]],
        ])->assertRedirect();

        $invoice = Invoice::query()->with('items')->firstOrFail();
        $item = $invoice->items->first();

        $this->assertSame('33000.00', $invoice->grand_total);
        $this->assertSame('5.250', $item->weight_grams);
        $this->assertSame('6500.00', $item->rate_per_gram);
        $this->assertSame('fixed', $item->pricing_type);
        $this->assertSame('33000.00', $item->line_total);
    }

    public function test_mixed_metal_invoice_and_initial_payment_are_created_atomically(): void
    {
        $customer = Customer::factory()->create();

        $response = $this->actingAs($this->admin)->post(route('admin.invoices.store'), [
            'customer_id' => $customer->id,
            'invoice_date' => today()->format('Y-m-d'),
            'items' => [
                ['item_name' => 'Gold Ring', 'metal_type' => 'gold', 'purity' => '22K/916', 'quantity' => 1, 'weight_grams' => '5.250', 'rate_per_gram' => '6500', 'pricing_type' => 'weight'],
                ['item_name' => 'Gold Tops', 'metal_type' => 'gold', 'purity' => '18K', 'quantity' => 2, 'pricing_type' => 'piece', 'tag_price' => '5100'],
                ['item_name' => 'Silver Payal', 'metal_type' => 'silver', 'purity' => '925', 'quantity' => 1, 'weight_grams' => '120.000', 'rate_per_gram' => '85', 'pricing_type' => 'weight'],
            ],
            'charges' => [
                ['charge_name' => '916 Hallmark Fee', 'charge_type' => 'hallmark', 'amount' => '900'],
                ['charge_name' => 'Making Charge', 'charge_type' => 'making', 'amount' => '3500'],
            ],
            'discount_total' => '925',
            'tax_total' => '0',
            'initial_payment' => [
                'amount' => '18000',
                'payment_method' => 'upi',
                'paid_at' => today()->format('Y-m-d'),
                'transaction_reference' => 'UPI-PHASE4-001',
            ],
        ]);

        $invoice = Invoice::query()->with(['items', 'charges'])->firstOrFail();
        $response->assertRedirect(route('admin.invoices.show', $invoice));
        $this->assertSame('54525.00', $invoice->subtotal);
        $this->assertSame('4400.00', $invoice->charges_total);
        $this->assertSame('58000.00', $invoice->grand_total);
        $this->assertSame('40000.00', $invoice->outstanding());
        $this->assertCount(3, $invoice->items);
        $this->assertSame(2, $invoice->items->where('metal_type', 'gold')->count());
        $this->assertSame(1, $invoice->items->where('metal_type', 'silver')->count());
        $this->assertDatabaseHas('payments', [
            'customer_id' => $customer->id,
            'amount' => 18000,
            'payment_method' => 'upi',
            'transaction_reference' => 'UPI-PHASE4-001',
        ]);
        $this->assertDatabaseHas('payment_allocations', [
            'invoice_id' => $invoice->id,
            'amount' => 18000,
        ]);
    }

    public function test_weight_calculation_rounds_decimal_values_to_money_precision(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs($this->admin)->post(route('admin.invoices.store'), [
            'customer_id' => $customer->id,
            'invoice_date' => today()->format('Y-m-d'),
            'items' => [[
                'item_name' => 'Precision Item', 'metal_type' => 'gold', 'purity' => '22K/916',
                'quantity' => 1, 'weight_grams' => '0.333', 'rate_per_gram' => '123.45', 'pricing_type' => 'weight',
            ]],
            'discount_total' => 0,
            'tax_total' => 0,
        ])->assertRedirect();

        $this->assertSame('41.11', Invoice::query()->firstOrFail()->grand_total);
    }

    public function test_initial_payment_can_settle_the_remainder_as_kasar(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs($this->admin)->post(route('admin.invoices.store'), [
            'customer_id' => $customer->id,
            'invoice_date' => today()->format('Y-m-d'),
            'items' => [[
                'item_name' => 'Settlement Ring', 'metal_type' => 'gold', 'purity' => '22K/916',
                'quantity' => 1, 'pricing_type' => 'fixed', 'tag_price' => 39000,
            ]],
            'initial_payment' => [
                'amount' => 38000,
                'settlement_adjustment' => 1000,
                'payment_method' => 'cash',
                'paid_at' => today()->format('Y-m-d'),
            ],
        ])->assertRedirect();

        $invoice = Invoice::query()->firstOrFail();
        $this->assertSame('0.00', $invoice->outstanding());
        $this->assertDatabaseHas('payment_allocations', [
            'invoice_id' => $invoice->id,
            'amount' => 38000,
            'settlement_adjustment' => 1000,
        ]);
    }

    public function test_invalid_pricing_fields_are_returned_to_the_form(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs($this->admin)
            ->from(route('admin.invoices.create'))
            ->post(route('admin.invoices.store'), [
                'customer_id' => $customer->id,
                'invoice_date' => today()->format('Y-m-d'),
                'items' => [[
                    'item_name' => 'Invalid Item', 'metal_type' => 'gold', 'purity' => '22K/916',
                    'quantity' => 1, 'weight_grams' => 0, 'rate_per_gram' => 0, 'pricing_type' => 'weight',
                ]],
                'tax_total' => 100,
            ])
            ->assertRedirect(route('admin.invoices.create'))
            ->assertSessionHasErrors(['items.0.weight_grams', 'items.0.rate_per_gram', 'tax_total']);

        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_initial_overpayment_rolls_back_invoice_payment_and_sequence(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs($this->admin)
            ->from(route('admin.invoices.create'))
            ->post(route('admin.invoices.store'), [
                'customer_id' => $customer->id,
                'invoice_date' => today()->format('Y-m-d'),
                'items' => [[
                    'item_name' => 'Fixed Item', 'metal_type' => 'gold', 'purity' => '18K',
                    'quantity' => 1, 'pricing_type' => 'fixed', 'tag_price' => 1000,
                ]],
                'initial_payment' => ['amount' => 1200, 'payment_method' => 'cash'],
            ])
            ->assertRedirect(route('admin.invoices.create'))
            ->assertSessionHasErrors('invoice');

        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('document_sequences', 0);
    }

    public function test_inline_customer_creation_returns_auto_selection_payload_and_rejects_duplicate(): void
    {
        $response = $this->actingAs($this->admin)->postJson(route('admin.customers.inline.store'), [
            'name_en' => 'Spoken Customer',
            'name_gu' => 'બોલાયેલ ગ્રાહક',
            'mobile' => '+91 98989 87878',
        ]);

        $customer = Customer::query()->where('normalized_mobile', '9898987878')->firstOrFail();
        $response->assertCreated()
            ->assertJsonPath('customer.id', $customer->id)
            ->assertJsonPath('customer.name', 'બોલાયેલ ગ્રાહક');

        $this->actingAs($this->admin)->postJson(route('admin.customers.inline.store'), [
            'name_en' => 'Duplicate',
            'mobile' => '9898987878',
        ])->assertUnprocessable()->assertJsonValidationErrors('mobile');
    }

    public function test_invoice_summary_page_displays_items_payment_and_due(): void
    {
        $customer = Customer::factory()->create();
        $this->actingAs($this->admin)->post(route('admin.invoices.store'), [
            'customer_id' => $customer->id,
            'invoice_date' => today()->format('Y-m-d'),
            'items' => [[
                'item_name' => 'Summary Ring', 'metal_type' => 'gold', 'purity' => '22K/916',
                'quantity' => 1, 'pricing_type' => 'fixed', 'tag_price' => 2500,
            ]],
            'initial_payment' => ['amount' => 500, 'payment_method' => 'cash'],
        ]);
        $invoice = Invoice::query()->firstOrFail();

        $this->actingAs($this->admin)
            ->get(route('admin.invoices.show', $invoice))
            ->assertOk()
            ->assertSee('Summary Ring')
            ->assertSee('₹2,500.00')
            ->assertSee('₹500.00')
            ->assertSee('₹2,000.00')
            ->assertSee('Partial');
    }

    public function test_non_admin_cannot_access_billing(): void
    {
        $customerUser = User::factory()->create();

        $this->actingAs($customerUser)
            ->get(route('admin.invoices.create'))
            ->assertForbidden();
    }
}
