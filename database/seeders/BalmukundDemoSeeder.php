<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\User;
use App\Services\CustomerService;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class BalmukundDemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@balmukund.test'],
            ['name' => 'Balmukund Admin', 'password' => Hash::make('ChangeMe123!'), 'role' => 'admin'],
        );

        $customer = Customer::query()->where('normalized_mobile', '9876543210')->first()
            ?? app(CustomerService::class)->create([
                'name_en' => 'Demo Customer',
                'name_gu' => 'ડેમો ગ્રાહક',
                'mobile' => '+91 98765 43210',
                'address_en' => 'Demo address, Gujarat',
                'address_gu' => 'ડેમો સરનામું, ગુજરાત',
            ]);

        $invoice = Invoice::query()->where('customer_id', $customer->id)->where('notes', 'DEMO DATA')->first();
        if (! $invoice) {
            $invoice = app(InvoiceService::class)->create([
                'customer_id' => $customer->id,
                'items' => [
                    ['item_name' => 'Gold Ring', 'metal_type' => 'gold', 'purity' => '22K/916', 'quantity' => 1, 'weight_grams' => '5.250', 'rate_per_gram' => '6500', 'pricing_type' => 'weight'],
                    ['item_name' => 'Gold Earrings', 'metal_type' => 'gold', 'purity' => '22K/916', 'quantity' => 1, 'weight_grams' => '7.100', 'rate_per_gram' => '6450', 'pricing_type' => 'weight'],
                    ['item_name' => 'Silver Payal', 'metal_type' => 'silver', 'purity' => '925', 'quantity' => 1, 'weight_grams' => '120.000', 'rate_per_gram' => '85', 'pricing_type' => 'weight'],
                ],
                'charges' => [
                    ['charge_name' => '916 Hallmark Fee', 'charge_type' => 'hallmark', 'amount' => '900'],
                    ['charge_name' => 'Making Charge', 'charge_type' => 'making', 'amount' => '3500'],
                ],
                'discount_total' => '520',
                'notes' => 'DEMO DATA',
            ], $admin);
        }

        foreach ([['25000', 'cash'], ['20000', 'upi'], ['10000', 'bank_transfer']] as $index => [$amount, $method]) {
            app(PaymentService::class)->record([
                'customer_id' => $customer->id,
                'amount' => $amount,
                'payment_method' => $method,
                'transaction_reference' => "DEMO-PAY-{$index}",
                'idempotency_key' => sprintf('00000000-0000-4000-8000-%012d', $index + 1),
                'allocations' => [['invoice_id' => $invoice->id, 'amount' => $amount]],
                'notes' => 'DEMO DATA',
            ], $admin);
        }
    }
}
