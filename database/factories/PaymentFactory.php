<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Payment> */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'receipt_number' => 'TEST-RCP-'.fake()->unique()->numerify('######'),
            'amount' => fake()->randomFloat(2, 100, 10000),
            'payment_method' => fake()->randomElement(['cash', 'upi', 'bank_transfer', 'card']),
            'paid_at' => now(),
            'received_by' => User::factory()->state(['role' => 'admin']),
            'status' => Payment::STATUS_POSTED,
        ];
    }
}
