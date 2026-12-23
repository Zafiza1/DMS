<?php

namespace Database\Factories;

use App\Domain\MasterData\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Employee> */
class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    public function definition(): array
    {
        return [
            'employee_no' => 'EMP-'.strtoupper(Str::random(10)),
            'name' => fake()->name(),
            'position' => 'Staf',
            'is_active' => true,
        ];
    }
}
