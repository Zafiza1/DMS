<?php

namespace Tests\Feature\Fleet;

use App\Domain\Fleet\Models\CrewMember;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\FleetSeeder;

/** Review 2026-12-18: a crew record is linked to its field login from the crew form (driver ↔ driver, helper ↔ helper). */
class CrewLoginLinkTest extends CrewTestCase
{
    private function login(string $role): User
    {
        return User::where('email', "{$role}@dms.local")->firstOrFail();
    }

    public function test_candidates_are_unlinked_active_field_logins(): void
    {
        $driver = $this->login('driver');
        $helper = $this->login('helper');

        $ids = collect($this->as('supervisor')->getJson('/api/v1/crew/login-candidates')->assertOk()->json('data'))->pluck('role', 'id');
        $this->assertSame('driver', $ids[$driver->id]);
        $this->assertSame('helper', $ids[$helper->id]);
        $this->assertFalse($ids->has($this->login('supervisor')->id), 'office roles are never candidates');

        $this->assertSame([$helper->id], collect($this->as('supervisor')->getJson('/api/v1/crew/login-candidates?role=helper')->json('data'))->pluck('id')->all());

        $linked = $this->crew(['user_id' => $driver->id]);
        $this->assertNotContains($driver->id, collect($this->as('supervisor')->getJson('/api/v1/crew/login-candidates')->json('data'))->pluck('id'));
        $this->assertContains($driver->id, collect($this->as('supervisor')->getJson("/api/v1/crew/login-candidates?crewMember={$linked->id}")->json('data'))->pluck('id'), 'the record keeps its own link');

        $driver->update(['is_active' => false]);
        $linked->update(['user_id' => null]);
        $this->assertNotContains($driver->id, collect($this->as('supervisor')->getJson('/api/v1/crew/login-candidates')->json('data'))->pluck('id'));
    }

    public function test_a_helper_record_links_to_a_helper_login_and_roles_must_match(): void
    {
        $helper = $this->login('helper');
        $id = $this->as('supervisor')->postJson('/api/v1/crew', ['name' => 'Helper Uji', 'role' => 'helper', 'user_id' => $helper->id])
            ->assertCreated()->json('data.id');
        $this->assertSame($helper->id, CrewMember::find($id)->user_id);

        $this->as('supervisor')->postJson('/api/v1/crew', $this->driverPayload(['user_id' => $this->login('helper')->id]))
            ->assertUnprocessable()->assertJsonValidationErrors(['user_id']);
        $this->as('supervisor')->postJson('/api/v1/crew', $this->driverPayload(['user_id' => $this->login('supervisor')->id]))
            ->assertUnprocessable()->assertJsonValidationErrors(['user_id']);

        $this->as('supervisor')->patchJson("/api/v1/crew/{$id}", ['user_id' => null])->assertOk();
        $this->assertNull(CrewMember::find($id)->user_id);
    }

    public function test_demo_seed_links_the_driver_and_helper_logins(): void
    {
        $this->seed([FleetSeeder::class, DemoSeeder::class]);
        $this->seed(DemoSeeder::class); // idempotent

        $this->assertSame('Driver Satu', CrewMember::where('user_id', $this->login('driver')->id)->value('name'));
        $this->assertSame('Helper Satu', CrewMember::where('user_id', $this->login('helper')->id)->value('name'));

        // Seeded drivers carry a SIM class, so saving them from the crew form passes validation.
        $seeded = CrewMember::where('name', 'Driver Satu')->firstOrFail();
        $this->as('supervisor')->patchJson("/api/v1/crew/{$seeded->id}", ['name' => 'Driver Satu', 'role' => 'driver', 'is_active' => true, 'user_id' => null])->assertOk();
    }

    private function driverPayload(array $overrides = []): array
    {
        return $overrides + ['name' => 'Sopir Uji', 'role' => 'driver', 'license_no' => 'SIM-1', 'license_class' => 'B2'];
    }
}
