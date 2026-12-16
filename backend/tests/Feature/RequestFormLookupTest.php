<?php

namespace Tests\Feature;

use App\Domain\Identity\Models\Department;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\IntakeFixtures;
use Tests\TestCase;

/** Lookups the request form (T-078) needs: GET /departments and the stop's locationId. */
class RequestFormLookupTest extends TestCase
{
    use IntakeFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpIntake();
    }

    public function test_departments_lists_only_active_ones_ordered_by_name(): void
    {
        Department::create(['code' => 'ZZA', 'name' => 'Aaa Pertama', 'is_active' => true]);
        Department::create(['code' => 'OFF', 'name' => 'Nonaktif', 'is_active' => false]);

        $rows = $this->actingAs($this->admin)->getJson('/api/v1/departments')->assertOk()->json('data');

        $codes = array_column($rows, 'code');
        $this->assertContains('ZZA', $codes);
        $this->assertNotContains('OFF', $codes);
        $this->assertSame('ZZA', $rows[0]['code']);
        $this->assertSame(['id', 'code', 'name'], array_keys($rows[0]));
    }

    public function test_departments_is_readable_by_the_four_web_roles(): void
    {
        foreach ([$this->admin, $this->supervisor, $this->manager, $this->superAdmin] as $user) {
            $this->actingAs($user)->getJson('/api/v1/departments')->assertOk();
        }
    }

    public function test_departments_needs_authentication(): void
    {
        $this->getJson('/api/v1/departments')->assertUnauthorized();
    }

    public function test_request_stops_return_their_location_id(): void
    {
        $draft = $this->createDraft();

        $stops = $this->actingAs($this->admin)->getJson("/api/v1/requests/{$draft->id}")->assertOk()->json('data.locations');

        $this->assertSame(
            [$this->pickup->id, $this->delivery->id],
            array_column($stops, 'locationId')
        );
    }
}
