<?php

namespace Tests\Feature\Fleet;

use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Shared setup of the T-064 vehicle tests: seeded roles and a role-switching helper. */
abstract class VehicleTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
    }

    protected function as(string $role): self
    {
        $this->app['auth']->forgetGuards();

        return $this->actingAs(User::where('email', "{$role}@dms.local")->firstOrFail());
    }

    /** @return array<string, mixed> */
    protected function payload(array $overrides = []): array
    {
        return array_merge([
            'plate_no' => 'B '.random_int(1000, 9999).' '.strtoupper(Str::random(3)),
            'type' => 'cylinder_truck',
            'ownership' => 'own',
            'capacity_weight_kg' => 4000,
            'eligible_cargo' => ['general'],
        ], $overrides);
    }
}
