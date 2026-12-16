<?php

namespace Tests\Feature;

use App\Domain\Locations\Models\Location;
use App\Domain\Locations\Rules\SelectableLocation;
use App\Domain\Locations\Services\LocationKey;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** T-055: locations API (API-SPEC 5.4a; SECURITY-PLAN 5.1 `location:view`, `location:manage`, `request:enter`). */
class LocationApiTest extends TestCase
{
    use RefreshDatabase;

    private const EMAILS = [
        'super_admin' => 'superadmin@dms.local', 'manager' => 'manager@dms.local', 'supervisor' => 'supervisor@dms.local',
        'dist_admin' => 'distadmin@dms.local', 'driver' => 'driver@dms.local', 'helper' => 'helper@dms.local',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
    }

    private function as(string $role): static
    {
        return $this->actingAs(User::where('email', self::EMAILS[$role])->firstOrFail());
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'code' => 'LOC-T1', 'name' => 'Gudang Cikarang', 'type' => 'warehouse', 'address' => 'Jl. Industri No. 5',
            'city' => 'Bekasi', 'region' => 'Jawa Barat',
        ], $overrides);
    }

    /** A request the Admin may edit; `draft` is a state T-056 adds to the enum, so it is written raw. */
    private function editableRequest(string $status = 'revision', string $requesterRole = 'dist_admin'): DistributionRequest
    {
        $requester = User::where('email', self::EMAILS[$requesterRole])->firstOrFail();
        $request = DistributionRequest::factory()->create(['requester_user_id' => $requester->id, 'status' => 'revision']);
        if ($status !== 'revision') {
            DB::table('distribution_requests')->where('id', $request->id)->update(['status' => $status]);
        }

        return $request;
    }

    private function stop(string $name, ?string $address, array $extra = []): string
    {
        static $seq = 0;
        $id = (string) Str::uuid();
        DB::table('request_locations')->insert(array_merge([
            'id' => $id, 'distribution_request_id' => DistributionRequest::factory()->create()->id, 'seq' => ++$seq, 'role' => 'pickup',
            'location_name' => $name, 'address' => $address, 'created_at' => '2026-11-01 10:00:00', 'updated_at' => '2026-11-01 10:00:00',
        ], $extra));

        return $id;
    }

    public function test_admin_uses_request_route(): void
    {
        $admin = User::where('email', self::EMAILS['dist_admin'])->firstOrFail();
        foreach (['draft', 'revision'] as $status) {
            $request = $this->editableRequest($status);
            $response = $this->as('dist_admin')->postJson("/api/v1/requests/{$request->id}/locations", $this->payload([
                'name' => "Lokasi {$status}",
                // Trust columns and a code are never taken from the body.
                'code' => 'LOC-M-000001', 'source' => 'master', 'is_active' => false, 'created_by' => (string) Str::uuid(),
                'created_via_request_id' => (string) Str::uuid(), 'migration_key' => str_repeat('a', 64),
            ]))->assertCreated()
                ->assertJsonPath('data.source', 'request_form')
                ->assertJsonPath('data.isActive', true)
                ->assertJsonPath('data.createdViaRequestId', $request->id);

            $location = Location::findOrFail($response->json('data.id'));
            $this->assertMatchesRegularExpression('/^LOC-R-\d{6}$/', $location->code);
            $this->assertSame($admin->id, $location->created_by);
            $this->assertNull($location->migration_key);
            $this->assertDatabaseHas('audit_logs', ['action' => 'location.created_via_request', 'actor_user_id' => $admin->id, 'entity_id' => $location->id]);
        }
        $this->assertDatabaseMissing('code_sequences', ['prefix' => 'LOC-M']);
    }

    public function test_request_route_refuses_wrong_state_owner_and_role(): void
    {
        $body = $this->payload();
        $submitted = $this->editableRequest('submitted');
        $this->as('dist_admin')->postJson("/api/v1/requests/{$submitted->id}/locations", $body)->assertForbidden();

        $others = $this->editableRequest('revision', 'manager');
        $this->as('dist_admin')->postJson("/api/v1/requests/{$others->id}/locations", $body)->assertForbidden();

        $mine = $this->editableRequest();
        foreach (['super_admin', 'manager', 'supervisor', 'driver', 'helper'] as $role) {
            $this->as($role)->postJson("/api/v1/requests/{$mine->id}/locations", $body)->assertForbidden();
        }
        $this->assertSame(0, Location::count());
    }

    public function test_admin_cannot_post_locations(): void
    {
        $this->as('dist_admin')->postJson('/api/v1/locations', $this->payload())
            ->assertForbidden()
            ->assertJsonPath('error.code', 'LOCATION_CREATE_RESTRICTED');
        // The refusal does not depend on the body being valid.
        $this->as('dist_admin')->postJson('/api/v1/locations', [])->assertForbidden()->assertJsonPath('error.code', 'LOCATION_CREATE_RESTRICTED');
        $this->assertSame(0, Location::count());
    }

    public function test_admin_cannot_patch(): void
    {
        $location = Location::factory()->create(['source' => 'request_form']);
        $this->as('dist_admin')->patchJson("/api/v1/locations/{$location->id}", ['is_active' => false])->assertForbidden();
        $this->as('dist_admin')->patchJson("/api/v1/locations/{$location->id}", ['name' => 'Baru'])->assertForbidden();
        $this->assertTrue($location->fresh()->is_active);
    }

    public function test_every_role_gets_the_matrix_outcome(): void
    {
        $location = Location::factory()->create();
        $request = $this->editableRequest();
        // role => [list and show, post, patch, request route, migrate]
        $expected = [
            'super_admin' => [200, 201, 200, 403, 200],
            'manager' => [200, 403, 403, 403, 403],
            'supervisor' => [200, 201, 200, 403, 403],
            'dist_admin' => [200, 403, 403, 201, 403],
            'driver' => [403, 403, 403, 403, 403],
            'helper' => [403, 403, 403, 403, 403],
        ];
        foreach ($expected as $role => [$read, $post, $patch, $fromRequest, $migrate]) {
            $this->as($role)->getJson('/api/v1/locations')->assertStatus($read);
            $this->as($role)->getJson("/api/v1/locations/{$location->id}")->assertStatus($read);
            $this->as($role)->postJson('/api/v1/locations', $this->payload(['code' => 'LOC-'.strtoupper($role), 'name' => "N {$role}"]))->assertStatus($post);
            $this->as($role)->patchJson("/api/v1/locations/{$location->id}", ['access_notes' => "by {$role}"])->assertStatus($patch);
            $this->as($role)->postJson("/api/v1/requests/{$request->id}/locations", $this->payload(['name' => "R {$role}"]))->assertStatus($fromRequest);
            $this->as($role)->postJson('/api/v1/locations/migrate-from-requests')->assertStatus($migrate);
        }
        $this->app['auth']->forgetGuards();
        $this->postJson('/api/v1/locations', $this->payload())->assertUnauthorized();
    }

    public function test_supervisor_creates_and_edits_master_data_with_audit(): void
    {
        $id = $this->as('supervisor')->postJson('/api/v1/locations', $this->payload(['code' => 'loc-t1', 'latitude' => -6.2, 'longitude' => 106.8, 'time_window_start' => '08:00', 'contact_phone' => '0812']))
            ->assertCreated()
            ->assertJsonPath('data.code', 'LOC-T1')
            ->assertJsonPath('data.source', 'master')
            ->assertJsonPath('data.timeWindowStart', '08:00')
            ->assertJsonPath('data.latitude', -6.2)
            ->json('data.id');
        $this->assertDatabaseHas('audit_logs', ['action' => 'location.created', 'entity_id' => $id]);

        $this->as('super_admin')->patchJson("/api/v1/locations/{$id}", ['city' => 'Karawang', 'contact_phone' => '0899'])
            ->assertOk()->assertJsonPath('data.city', 'Karawang');
        $audit = DB::table('audit_logs')->where('action', 'location.updated')->first();
        $this->assertNotNull($audit);
        // Check the payload columns only: the row's random uuids may contain these digits by chance.
        $payload = $audit->before.$audit->after;
        $this->assertStringNotContainsString('0899', $payload, 'contact PII must not enter the audit log');
        $this->assertStringNotContainsString('0812', $payload);
        $this->assertStringContainsString('contact_changed', (string) $audit->after);

        $this->as('super_admin')->patchJson("/api/v1/locations/{$id}", ['is_active' => false])->assertOk()->assertJsonPath('data.isActive', false);
        $this->assertDatabaseHas('audit_logs', ['action' => 'location.deactivated', 'entity_id' => $id]);
        $this->as('super_admin')->patchJson("/api/v1/locations/{$id}", ['is_active' => true])->assertOk();
        $this->assertDatabaseHas('audit_logs', ['action' => 'location.reactivated', 'entity_id' => $id]);
    }

    public function test_patch_cannot_change_code_or_trust_columns(): void
    {
        $location = Location::factory()->create(['source' => 'master']);
        $this->as('supervisor')->patchJson("/api/v1/locations/{$location->id}", ['code' => 'LOC-X'])->assertUnprocessable();
        $this->as('supervisor')->patchJson("/api/v1/locations/{$location->id}", ['source' => 'migration', 'created_by' => (string) Str::uuid(), 'migration_key' => str_repeat('b', 64), 'access_notes' => 'ok'])->assertOk();
        $fresh = $location->fresh();
        $this->assertSame('master', $fresh->source->value);
        $this->assertNull($fresh->created_by);
        $this->assertNull($fresh->migration_key);
        $this->assertNotNull($fresh->updated_by);
    }

    public function test_validation_ranges_lengths_and_codes(): void
    {
        $post = fn (array $o) => $this->as('supervisor')->postJson('/api/v1/locations', $this->payload($o));
        $post(['latitude' => 90.5])->assertUnprocessable()->assertJsonValidationErrors('latitude');
        $post(['latitude' => -90.01])->assertUnprocessable()->assertJsonValidationErrors('latitude');
        $post(['longitude' => 180.5])->assertUnprocessable()->assertJsonValidationErrors('longitude');
        $post(['longitude' => -181])->assertUnprocessable()->assertJsonValidationErrors('longitude');
        $post(['latitude' => 'abc'])->assertUnprocessable();
        $post(['name' => str_repeat('n', 201)])->assertUnprocessable()->assertJsonValidationErrors('name');
        $post(['type' => 'depot'])->assertUnprocessable()->assertJsonValidationErrors('type');
        $post(['code' => 'bad code!'])->assertUnprocessable()->assertJsonValidationErrors('code');
        $post(['time_window_start' => '25:00'])->assertUnprocessable();
        $post(['code' => null])->assertUnprocessable();
        foreach (['LOC-M-000099', 'loc-m-000099', 'LOC-R-000001', 'LOC-T-000001'] as $reserved) {
            $post(['code' => $reserved])->assertUnprocessable()->assertJsonValidationErrors('code');
        }
        $post(['latitude' => 90, 'longitude' => -180, 'code' => 'EDGE-1'])->assertCreated();

        $post(['code' => 'DUP-1', 'name' => 'Satu'])->assertCreated();
        $post(['code' => 'dup-1', 'name' => 'Dua'])->assertUnprocessable()->assertJsonPath('error.code', 'LOCATION_CODE_TAKEN');
        $post(['code' => 'ERP-A', 'name' => 'Tiga', 'erp_partner_code' => 'P-1'])->assertCreated();
        $post(['code' => 'ERP-B', 'name' => 'Empat', 'erp_partner_code' => 'P-1'])->assertUnprocessable()->assertJsonValidationErrors('erp_partner_code');
    }

    public function test_duplicate_needs_confirmation(): void
    {
        $first = $this->as('supervisor')->postJson('/api/v1/locations', $this->payload())->assertCreated()->json('data');

        $response = $this->as('supervisor')->postJson('/api/v1/locations', $this->payload(['code' => 'LOC-T2', 'name' => '  gudang   CIKARANG ', 'address' => 'jl. industri no. 5']))
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'VALIDATION_FAILED')
            ->assertJsonPath('error.details.0.issue', 'POSSIBLE_DUPLICATE')
            ->assertJsonPath('error.details.0.matchingIds.0', $first['id'])
            ->assertJsonPath('error.details.0.matches.0.code', 'LOC-T1');
        $this->assertArrayHasKey('errors', $response->json());
        $this->assertSame(1, Location::count());

        $this->as('supervisor')->postJson('/api/v1/locations', $this->payload(['code' => 'LOC-T2', 'confirm_duplicate' => true]))->assertCreated();
        $this->assertSame(2, Location::count());

        // Same name, other address: not a duplicate.
        $this->as('supervisor')->postJson('/api/v1/locations', $this->payload(['code' => 'LOC-T3', 'address' => 'Jl. Lain 9']))->assertCreated();

        // The request route runs the same check (and Admin can confirm too).
        $request = $this->editableRequest();
        $this->as('dist_admin')->postJson("/api/v1/requests/{$request->id}/locations", $this->payload())
            ->assertUnprocessable()->assertJsonPath('error.details.0.issue', 'POSSIBLE_DUPLICATE');
        $this->as('dist_admin')->postJson("/api/v1/requests/{$request->id}/locations", $this->payload(['confirm_duplicate' => true]))->assertCreated();

        // Editing name/address into a duplicate is checked too; a row is never a duplicate of itself.
        $other = Location::where('code', 'LOC-T3')->firstOrFail();
        $this->as('supervisor')->patchJson("/api/v1/locations/{$other->id}", ['address' => 'Jl. Industri No. 5'])->assertUnprocessable()->assertJsonPath('error.details.0.issue', 'POSSIBLE_DUPLICATE');
        $this->as('supervisor')->patchJson("/api/v1/locations/{$first['id']}", ['name' => 'Gudang Cikarang'])->assertOk();
    }

    public function test_duplicate_check_sees_migrated_locations(): void
    {
        Location::factory()->create(['name' => 'PT Maju', 'address' => 'Jl. A 1']);
        DB::table('locations')->where('name', 'PT Maju')->update(['migration_key' => LocationKey::for('PT Maju', 'Jl. A 1'), 'source' => 'migration']);
        $this->as('supervisor')->postJson('/api/v1/locations', $this->payload(['name' => 'pt maju', 'address' => 'JL. A 1']))
            ->assertUnprocessable()->assertJsonPath('error.details.0.issue', 'POSSIBLE_DUPLICATE');
    }

    public function test_no_delete_route(): void
    {
        $location = Location::factory()->create();
        foreach (['super_admin', 'supervisor', 'manager', 'dist_admin'] as $role) {
            $this->as($role)->deleteJson("/api/v1/locations/{$location->id}")->assertStatus(405);
            $this->as($role)->deleteJson('/api/v1/locations')->assertStatus(405);
        }
        $this->assertNotNull($location->fresh());
    }

    public function test_inactive_refused_on_request(): void
    {
        // Request intake (T-056) attaches this rule to a stop's location_id; the behaviour is fixed here.
        $active = Location::factory()->create();
        $inactive = Location::factory()->inactive()->create(['code' => 'LOC-OFF']);
        $check = fn (mixed $id) => Validator::make(['location_id' => $id], ['location_id' => [new SelectableLocation]]);

        $this->assertTrue($check($active->id)->passes());
        $bad = $check($inactive->id);
        $this->assertTrue($bad->fails());
        $this->assertSame('LOCATION_INACTIVE: Lokasi LOC-OFF tidak aktif', $bad->errors()->first('location_id'));
        $this->assertStringStartsWith('LOCATION_NOT_FOUND', $check((string) Str::uuid())->errors()->first('location_id'));
        $this->assertStringStartsWith('LOCATION_NOT_FOUND', $check('not-a-uuid')->errors()->first('location_id'));

        // Deactivating through the API flips the outcome.
        $this->as('supervisor')->patchJson("/api/v1/locations/{$active->id}", ['is_active' => false])->assertOk();
        $this->assertTrue($check($active->id)->fails());
    }

    public function test_typeahead_filters(): void
    {
        Location::factory()->create(['code' => 'LOC-A1', 'name' => 'Gudang Jakarta', 'address' => 'Jl. Sudirman 1', 'city' => 'Jakarta', 'region' => 'DKI', 'type' => 'warehouse']);
        Location::factory()->create(['code' => 'LOC-A2', 'name' => 'Toko Bandung', 'address' => 'Jl. Asia Afrika', 'city' => 'Bandung', 'region' => 'Jawa Barat', 'type' => 'customer']);
        Location::factory()->inactive()->create(['code' => 'LOC-A3', 'name' => 'Gudang Lama', 'address' => 'Jl. Tua', 'city' => 'Bandung', 'region' => 'Jawa Barat', 'type' => 'warehouse']);
        Location::factory()->create(['code' => 'LOC-A4', 'name' => '100% Baja_Utama', 'address' => 'Kawasan X', 'city' => 'Cikarang', 'region' => 'Jawa Barat', 'type' => 'supplier']);
        $codes = fn (string $query) => collect($this->as('manager')->getJson('/api/v1/locations'.$query)->assertOk()->json('data'))->pluck('code')->sort()->values()->all();

        $this->assertSame(['LOC-A1', 'LOC-A2', 'LOC-A3', 'LOC-A4'], $codes(''));
        $this->assertSame(['LOC-A1', 'LOC-A3'], $codes('?q=GUDANG'));          // case-insensitive, name
        $this->assertSame(['LOC-A2'], $codes('?q=asia'));                       // address
        $this->assertSame(['LOC-A2', 'LOC-A3'], $codes('?q=bandung'));          // city (and name of A2)
        $this->assertSame(['LOC-A4'], $codes('?q=loc-a4'));                     // code
        $this->assertSame(['LOC-A4'], $codes('?q='.urlencode('100%')));         // wildcards are literal
        $this->assertSame(['LOC-A4'], $codes('?q='.urlencode('a_u')));
        $this->assertSame(['LOC-A4'], $codes('?q='.urlencode('%')));            // only the row that holds a literal percent sign
        $this->assertSame(['LOC-A1', 'LOC-A3'], $codes('?type=warehouse'));
        $this->assertSame(['LOC-A2', 'LOC-A3', 'LOC-A4'], $codes('?region=jawa%20barat'));
        $this->assertSame(['LOC-A2', 'LOC-A3'], $codes('?city=BANDUNG'));
        $this->assertSame(['LOC-A1', 'LOC-A2', 'LOC-A4'], $codes('?active=1'));
        $this->assertSame(['LOC-A3'], $codes('?active=0'));
        $this->assertSame(['LOC-A3'], $codes('?q=gudang&active=0'));

        $this->as('manager')->getJson('/api/v1/locations?type=depot')->assertUnprocessable();
        $this->as('manager')->getJson('/api/v1/locations?limit=101')->assertUnprocessable();
        $this->as('manager')->getJson('/api/v1/locations?active=2')->assertUnprocessable();
        $this->as('manager')->getJson('/api/v1/locations?q='.str_repeat('x', 101))->assertUnprocessable();
    }

    public function test_cursor_pagination_and_query_count(): void
    {
        Location::factory()->count(7)->sequence(fn ($s) => ['name' => 'Lokasi '.$s->index])->create();
        $first = $this->as('manager')->getJson('/api/v1/locations?limit=3')->assertOk()->assertJsonCount(3, 'data');
        $next = $first->json('meta.next_cursor');
        $this->assertNotNull($next);
        $second = $this->as('manager')->getJson('/api/v1/locations?limit=3&cursor='.$next)->assertOk()->assertJsonCount(3, 'data');
        $this->assertEmpty(array_intersect(array_column($first->json('data'), 'id'), array_column($second->json('data'), 'id')));

        $user = User::where('email', self::EMAILS['manager'])->firstOrFail();
        $this->actingAs($user)->getJson('/api/v1/locations?limit=1')->assertOk(); // warm per-process caches
        DB::enableQueryLog();
        $this->actingAs($user)->getJson('/api/v1/locations?limit=1')->assertOk();
        $one = count(DB::getQueryLog());
        DB::flushQueryLog();
        $this->actingAs($user)->getJson('/api/v1/locations?limit=100')->assertOk();
        $this->assertSame($one, count(DB::getQueryLog()), 'query count must not grow with the page size');
    }

    public function test_show_counts_requests_and_bad_ids_are_404(): void
    {
        $location = Location::factory()->create();
        $a = DistributionRequest::factory()->create();
        $b = DistributionRequest::factory()->create();
        foreach ([[$a, 1], [$a, 2], [$b, 1]] as [$request, $seq]) {
            DB::table('request_locations')->insert(['id' => (string) Str::uuid(), 'distribution_request_id' => $request->id, 'seq' => $seq, 'role' => 'pickup', 'location_name' => 'x', 'location_id' => $location->id]);
        }
        $this->as('dist_admin')->getJson("/api/v1/locations/{$location->id}")->assertOk()->assertJsonPath('data.usedByRequests', 2);
        $this->as('dist_admin')->getJson('/api/v1/locations')->assertOk()->assertJsonMissingPath('data.0.usedByRequests');

        $this->as('super_admin')->getJson('/api/v1/locations/not-a-uuid')->assertNotFound();
        $this->as('super_admin')->getJson('/api/v1/locations/'.Str::uuid())->assertNotFound();
        $this->as('supervisor')->patchJson('/api/v1/locations/not-a-uuid', ['city' => 'x'])->assertNotFound();
        $this->as('dist_admin')->postJson('/api/v1/requests/not-a-uuid/locations', $this->payload())->assertNotFound();
        $this->as('dist_admin')->postJson('/api/v1/requests/'.Str::uuid().'/locations', $this->payload())->assertNotFound();
    }

    // Owner-only on PostgreSQL (S3 security review F2): ci/pg.sh runs it as dms_owner, the rest of the suite as dms_app.
    #[Group('pg-owner')]
    public function test_migrate_tool_idempotent(): void
    {
        $this->stop('PT Maju', 'Jl. A 1', ['contact_name' => 'Budi Rahasia', 'contact_phone' => '0811000', 'lat' => -6.2, 'lng' => 106.8]);
        $this->stop('  pt   MAJU ', 'jl. a 1', ['contact_name' => 'Sari Rahasia', 'lat' => 95, 'lng' => 107]); // same place; latest wins, bad lat dropped
        $this->stop('Toko B', null);
        $this->stop('Toko B', '');
        $this->stop('   ', 'Jl. kosong');                                      // no name: skipped
        $linked = Location::factory()->create(['name' => 'Sudah Ada']);
        $this->stop('Sudah Ada', 'Jl. Tertaut', ['location_id' => $linked->id]); // already linked: not a candidate
        $before = Location::count();

        $this->as('supervisor')->postJson('/api/v1/locations/migrate-from-requests')->assertForbidden();
        $this->as('super_admin')->postJson('/api/v1/locations/migrate-from-requests', ['dry_run' => true])
            ->assertOk()->assertJsonPath('data', ['distinct' => 2, 'existing' => 0, 'created' => 2, 'dryRun' => true]);
        $this->assertSame($before, Location::count(), 'dry run writes nothing');

        $this->as('super_admin')->postJson('/api/v1/locations/migrate-from-requests')
            ->assertOk()->assertJsonPath('data', ['distinct' => 2, 'existing' => 0, 'created' => 2, 'dryRun' => false]);
        $created = Location::where('source', 'migration')->get();
        $this->assertCount(2, $created);
        foreach ($created as $location) {
            $this->assertMatchesRegularExpression('/^LOC-T-\d{6}$/', $location->code);
            $this->assertNull($location->contact_name, 'contact is not copied (Q-S7-3)');
            $this->assertNull($location->contact_phone);
            $this->assertSame('other', $location->type->value);
            $this->assertTrue($location->is_active);
            $this->assertNotNull($location->created_by);
        }
        $maju = Location::where('migration_key', LocationKey::for('PT Maju', 'Jl. A 1'))->firstOrFail();
        $this->assertSame('pt MAJU', $maju->name);
        $this->assertNull($maju->latitude, 'out-of-range coordinate is dropped');
        $this->assertDatabaseMissing('code_sequences', ['prefix' => 'LOC-M']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'location.migrated_from_requests']);
        $this->assertSame(0, DB::table('data_migration_log')->count(), 'the tool links nothing and logs nothing');
        $this->assertSame(1, DB::table('request_locations')->whereNotNull('location_id')->count(), 'only the pre-linked stop is linked');

        $snapshot = DB::table('locations')->orderBy('code')->pluck('updated_at', 'code')->all();
        $this->as('super_admin')->postJson('/api/v1/locations/migrate-from-requests')
            ->assertOk()->assertJsonPath('data', ['distinct' => 2, 'existing' => 2, 'created' => 0, 'dryRun' => false]);
        $this->assertSame($before + 2, Location::count());
        $this->assertSame($snapshot, DB::table('locations')->orderBy('code')->pluck('updated_at', 'code')->all());
        $this->assertSame(2, (int) DB::table('code_sequences')->where('prefix', 'LOC-T')->value('last_value'));
    }

    // Owner-only on PostgreSQL (S3 security review F2): ci/pg.sh runs it as dms_owner, the rest of the suite as dms_app.
    #[Group('pg-owner')]
    public function test_migrate_tool_agrees_with_migration_013(): void
    {
        $migration = require database_path('migrations/2026_12_05_130000_013_locations_from_request_stops.php');
        foreach ([['PT Maju', 'Jl. A 1'], ['  Ünï  Co ', null], ['X', '  Jl  B ']] as [$name, $address]) {
            $this->assertSame($migration::keyFor($name, $address), LocationKey::for($name, $address));
        }

        $this->stop('PT Maju', 'Jl. A 1');
        $this->stop('Toko B', 'Jl. B');
        $this->as('super_admin')->postJson('/api/v1/locations/migrate-from-requests')->assertOk()->assertJsonPath('data.created', 2);
        // 013 re-run after the tool: finds the tool's rows by key, creates nothing new, and links the stops to them.
        $this->assertSame(['locations' => 0, 'stops' => 2], $migration->linkStops());
        $this->assertSame(2, Location::count());
        // The 013 rollback undoes what 013 logged: the stops go back to unlinked. A tool row carries `updated_by`,
        // so the rollback keeps it ("edited since the migration") instead of deleting a human-run tool's output.
        Artisan::call('down');
        try {
            Artisan::call('dms:migration-013-rollback', ['--force' => true, '--reason' => 'test']);
        } finally {
            Artisan::call('up');
        }
        $this->assertSame(2, Location::count());
    }

    public function test_erp_draft_is_completable_by_any_admin_but_manual_stays_requester_only(): void
    {
        $erp = DistributionRequest::factory()->create(['requester_user_id' => null, 'source' => 'erp', 'entered_by' => null,
            'erp_system' => 'sap', 'erp_doc_type' => 'DO', 'erp_doc_no' => '1', 'erp_revision' => 1, 'status' => 'revision']);
        $this->as('dist_admin')->postJson("/api/v1/requests/{$erp->id}/locations", $this->payload(['name' => 'ERP stop']))->assertCreated();
        $this->as('supervisor')->postJson("/api/v1/requests/{$erp->id}/locations", $this->payload(['name' => 'ERP stop 2']))->assertForbidden();
        $this->as('manager')->postJson("/api/v1/requests/{$erp->id}/locations", $this->payload(['name' => 'ERP stop 3']))->assertForbidden();

        // A manual request without a requester is not an ERP draft: still refused.
        $manual = $this->editableRequest('revision', 'manager');
        $this->as('dist_admin')->postJson("/api/v1/requests/{$manual->id}/locations", $this->payload(['name' => 'M']))->assertForbidden();
        // A submitted ERP request is not editable.
        DB::table('distribution_requests')->where('id', $erp->id)->update(['status' => 'submitted']);
        $this->as('dist_admin')->postJson("/api/v1/requests/{$erp->id}/locations", $this->payload(['name' => 'ERP late']))->assertForbidden();
    }

    public function test_admin_route_refuses_erp_partner_code(): void
    {
        $request = $this->editableRequest();
        Location::factory()->erpMapped('ERP-TAKEN')->create();
        foreach (['ERP-TAKEN', 'ERP-FREE'] as $code) {
            $this->as('dist_admin')->postJson("/api/v1/requests/{$request->id}/locations", $this->payload(['erp_partner_code' => $code]))
                ->assertUnprocessable()->assertJsonValidationErrors('erp_partner_code');
        }
    }

    public function test_patch_keeps_own_erp_partner_code_and_access_notes_stay_out_of_audit(): void
    {
        $location = Location::factory()->erpMapped('ERP-OWN')->create();
        $this->as('supervisor')->patchJson("/api/v1/locations/{$location->id}", ['erp_partner_code' => 'ERP-OWN', 'access_notes' => 'gerbang kode QZX-4711', 'city' => 'Bogor'])->assertOk();
        $other = Location::factory()->erpMapped('ERP-OTHER')->create();
        $this->as('supervisor')->patchJson("/api/v1/locations/{$other->id}", ['erp_partner_code' => 'ERP-OWN'])->assertUnprocessable();
        $audit = DB::table('audit_logs')->where('action', 'location.updated')->first();
        // Non-hex marker: a random uuid or timestamp in the row can never contain it.
        $this->assertStringNotContainsString('QZX-4711', json_encode($audit));
        $this->assertStringContainsString('access_notes_changed', (string) $audit->after);
        $this->as('supervisor')->postJson('/api/v1/locations', $this->payload(['code' => 'N-1', 'access_notes' => 'rahasia QZX-9999']))->assertCreated();
        $this->assertStringNotContainsString('QZX-9999', json_encode(DB::table('audit_logs')->where('action', 'location.created')->get()));
    }

    public function test_boundaries_and_unauthenticated(): void
    {
        $this->as('supervisor')->postJson('/api/v1/locations', $this->payload(['latitude' => -90, 'longitude' => 180]))->assertCreated();
        $this->as('manager')->getJson('/api/v1/locations?limit=100')->assertOk();
        $this->as('manager')->getJson('/api/v1/locations?q='.str_repeat('x', 100))->assertOk();
        $this->as('manager')->getJson('/api/v1/locations?q='.str_repeat('x', 101))->assertUnprocessable();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/locations')->assertUnauthorized();
        $this->patchJson('/api/v1/locations/'.Str::uuid(), ['city' => 'x'])->assertUnauthorized();
    }

    public function test_migrate_audit_lists_codes_in_the_same_transaction(): void
    {
        $this->stop('Alpha', 'Jl. 1');
        $this->stop('Beta', 'Jl. 2');
        $this->as('super_admin')->postJson('/api/v1/locations/migrate-from-requests')->assertOk();
        $after = json_decode((string) DB::table('audit_logs')->where('action', 'location.migrated_from_requests')->value('after'), true);
        $this->assertSame(['LOC-T-000001', 'LOC-T-000002'], $after['codes']);
        $this->assertFalse($after['codes_truncated']);
    }

    public function test_time_window_end_must_be_after_start_on_all_routes(): void
    {
        $request = $this->editableRequest();
        $routes = [
            fn (array $w) => $this->as('supervisor')->postJson('/api/v1/locations', $this->payload($w + ['code' => 'TW-'.Str::random(5), 'name' => Str::random(8)])),
            fn (array $w) => $this->as('dist_admin')->postJson("/api/v1/requests/{$request->id}/locations", $this->payload($w + ['name' => Str::random(8)])),
        ];
        foreach ($routes as $call) {
            $call(['time_window_start' => '18:00', 'time_window_end' => '06:00'])->assertUnprocessable()->assertJsonValidationErrors('time_window_end');
            $call(['time_window_start' => '08:00', 'time_window_end' => '08:00'])->assertUnprocessable()->assertJsonValidationErrors('time_window_end');
            $call(['time_window_start' => '08:00', 'time_window_end' => '17:00'])->assertCreated();
            $call(['time_window_start' => '08:00'])->assertCreated();
            $call(['time_window_end' => '17:00'])->assertCreated();
        }

        $location = Location::factory()->create(['time_window_start' => '08:00:00', 'time_window_end' => '17:00:00']);
        $patch = fn (array $b) => $this->as('supervisor')->patchJson("/api/v1/locations/{$location->id}", $b);
        $patch(['time_window_start' => '18:00', 'time_window_end' => '06:00'])->assertUnprocessable()->assertJsonValidationErrors('time_window_end');
        $patch(['time_window_end' => '07:00'])->assertUnprocessable()->assertJsonValidationErrors('time_window_end');   // against stored start 08:00
        $patch(['time_window_start' => '17:00'])->assertUnprocessable()->assertJsonValidationErrors('time_window_end'); // equal to stored end
        $patch(['time_window_start' => '18:00'])->assertUnprocessable();
        $patch(['time_window_end' => '09:00'])->assertOk();
        $patch(['time_window_start' => '08:30'])->assertOk();
        $patch(['time_window_start' => null])->assertOk();
        $patch(['time_window_end' => '01:00'])->assertOk(); // no start left: nothing to compare
    }
}
