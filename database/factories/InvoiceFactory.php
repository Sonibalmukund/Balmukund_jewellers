<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Invoice> */
class InvoiceFactory extends Factory
{
    public function definition(): array
    {
        $total = fake()->randomFloat(2, 1000, 100000);

        return [
            'customer_id' => Customer::factory(),
            'invoice_number' => 'TEST-'.fake()->unique()->numerify('######'),
            'invoice_date' => today(),
            'subtotal' => $total,
            'charges_total' => 0,
            'discount_total' => 0,
            'tax_total' => 0,
            'grand_total' => $total,
            'status' => Invoice::STATUS_ISSUED,
            'issued_at' => now(),
            'created_by' => User::factory()->state(['role' => 'admin']),
        ];
    }
}
