<?php

namespace Database\Factories;

use App\Domain\MasterData\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Customer> */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        return [
            'code' => 'CUST-'.strtoupper(Str::random(10)),
            'name' => fake()->company(),
            'city' => 'Gresik',
            'region' => 'Jawa Timur',
            'is_active' => true,
        ];
    }
}
