<?php

namespace Tests\Feature;

use App\Domain\Identity\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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

    /** G-02: the request-type lookup follows /departments: any of the four web roles by default. */
    public function test_request_types_is_readable_by_the_four_web_roles(): void
    {
        foreach ([$this->admin, $this->supervisor, $this->manager, $this->superAdmin] as $user) {
            $this->actingAs($user)->getJson('/api/v1/request-types')->assertOk();
        }
    }

    /** G-02: without request:view (and without the settings read) a web user is refused. */
    public function test_request_types_is_refused_when_request_view_is_revoked(): void
    {
        DB::table('user_permission_overrides')->insert([
            'user_id' => $this->manager->id,
            'permission_id' => DB::table('permissions')->where('code', 'request:view')->value('id'),
            'effect' => 'revoke',
            'created_at' => now(),
        ]);

        $this->actingAs($this->manager->fresh())->getJson('/api/v1/request-types')->assertForbidden();
    }

    /** G-02 review PR100-03: the settings read alone is enough; revoking both refuses. */
    public function test_request_types_accepts_the_settings_read_alone_and_refuses_without_both(): void
    {
        $this->revoke($this->admin, 'request:view'); // dist_admin keeps settings:request-types-read
        $this->actingAs($this->admin->fresh())->getJson('/api/v1/request-types')->assertOk();

        $this->revoke($this->admin, 'settings:request-types-read');
        $this->actingAs($this->admin->fresh())->getJson('/api/v1/request-types')->assertForbidden();
    }

    private function revoke(User $user, string $code): void
    {
        DB::table('user_permission_overrides')->insert([
            'user_id' => $user->id,
            'permission_id' => DB::table('permissions')->where('code', $code)->value('id'),
            'effect' => 'revoke',
            'created_at' => now(),
        ]);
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
