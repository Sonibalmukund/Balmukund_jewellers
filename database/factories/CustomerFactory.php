<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Customer> */
class CustomerFactory extends Factory
{
    public function definition(): array
    {
        $mobile = '9'.fake()->unique()->numerify('#########');

        return [
            'name_en' => fake()->name(),
            'name_gu' => null,
            'mobile' => $mobile,
            'normalized_mobile' => $mobile,
            'email' => fake()->unique()->safeEmail(),
            'address_en' => fake()->address(),
            'address_gu' => null,
        ];
    }
}
