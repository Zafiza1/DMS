<?php

namespace Tests\Feature\Readiness;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\TripReadinessWarning;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Identity\Models\Permission;
use App\Domain\Planning\Models\Trip;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** T-066: `GET /readiness/warnings` (FR-025b, UF-19). */
class ReadinessWarningsApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
    }

    private function as(string $email): static
    {
        return $this->actingAs(User::where('email', "{$email}@dms.local")->firstOrFail());
    }

    public function test_lists_open_warnings_with_filters_and_cursor_and_hides_resolved_by_default(): void
    {
        $vehicle = Vehicle::factory()->create(['plate_no' => 'B 1234 XYZ']);
        $driver = CrewMember::factory()->create(['name' => 'Budi Uji']);
        $a = Trip::factory()->create(['trip_date' => '2026-12-20']);
        $b = Trip::factory()->create(['trip_date' => '2026-12-28']);
        TripReadinessWarning::factory()->create(['trip_id' => $a->id, 'resource_id' => $vehicle->id, 'raised_at' => '2026-12-15 01:00:00']);
        TripReadinessWarning::factory()->create(['trip_id' => $b->id, 'resource_type' => 'crew', 'resource_id' => $driver->id, 'code' => 'CREW_DOCUMENT_EXPIRED', 'document' => 'sim', 'raised_at' => '2026-12-14 01:00:00']);
        TripReadinessWarning::factory()->resolved()->create(['trip_id' => $a->id, 'resource_id' => $vehicle->id, 'document' => 'stnk']);

        $all = $this->as('manager')->getJson('/api/v1/readiness/warnings')->assertOk();
        $this->assertCount(2, $all->json('data'));
        $this->assertSame(['B 1234 XYZ', 'Budi Uji'], array_column($all->json('data'), 'resourceName'));
        $this->assertSame($a->code, $all->json('data.0.tripCode'));

        $this->assertCount(1, $this->as('supervisor')->getJson("/api/v1/readiness/warnings?tripId={$b->id}")->json('data'));
        $this->assertCount(1, $this->as('supervisor')->getJson('/api/v1/readiness/warnings?dateFrom=2026-12-25')->json('data'));
        $this->assertCount(1, $this->as('supervisor')->getJson('/api/v1/readiness/warnings?status=resolved')->json('data'));
        $this->assertCount(3, $this->as('supervisor')->getJson('/api/v1/readiness/warnings?status=all')->json('data'));

        $first = $this->as('manager')->getJson('/api/v1/readiness/warnings?limit=1')->assertOk();
        $this->assertCount(1, $first->json('data'));
        $next = $this->as('manager')->getJson('/api/v1/readiness/warnings?limit=1&cursor='.$first->json('meta.nextCursor'))->assertOk();
        $this->assertSame('CREW_DOCUMENT_EXPIRED', $next->json('data.0.code'));
    }

    /** APR-0018: the `readiness:view` permission decides, not the role. */
    public function test_only_holders_of_readiness_view_may_read(): void
    {
        $this->as('driver')->getJson('/api/v1/readiness/warnings')->assertForbidden();
        foreach (['superadmin', 'distadmin', 'supervisor'] as $who) {
            $this->as($who)->getJson('/api/v1/readiness/warnings')->assertOk();
        }

        $admin = User::where('email', 'distadmin@dms.local')->firstOrFail();
        $admin->permissionOverrides()->attach(Permission::where('code', 'readiness:view')->value('id'), ['effect' => 'revoke', 'created_at' => now()]);
        $this->as('distadmin')->getJson('/api/v1/readiness/warnings')->assertForbidden();
        $this->as('manager')->getJson('/api/v1/readiness/warnings?status=bogus')->assertUnprocessable();
    }
}
