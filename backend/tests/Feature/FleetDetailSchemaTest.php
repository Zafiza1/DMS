<?php

namespace Tests\Feature;

use App\Domain\Fleet\Enums\ReadinessResourceType;
use App\Domain\Fleet\Models\AppSetting;
use App\Domain\Fleet\Models\CrewLeave;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Shift;
use App\Domain\Fleet\Models\TripReadinessWarning;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Models\VehicleAttachment;
use App\Domain\Fleet\Models\VehicleBlock;
use App\Domain\Locations\Models\Location;
use App\Domain\Planning\Models\Trip;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\SuspendsHardening;
use Tests\TestCase;

/** T-040: migration 011 tables and columns (DATABASE-SCHEMA sections 5 and 6), both engines. */
#[Group('pg-owner')]
class FleetDetailSchemaTest extends TestCase
{
    use RefreshDatabase, SuspendsHardening;

    /** Unique per test: random plates collided (vehicles_plate_no_unique) now and then. */
    private int $plateSeq = 0;

    /**
     * Runs the closure in its own transaction and asserts the database refused it for the stated reason:
     * 'fk' (23503), 'check' (23514), 'notnull' (23502) on PostgreSQL, and the matching SQLite message.
     */
    private function assertRefused(callable $statement, string $why, string $kind): void
    {
        $expected = [
            'fk' => ['23503', 'FOREIGN KEY constraint failed'],
            'check' => ['23514', 'CHECK constraint failed'],
            'notnull' => ['23502', 'NOT NULL constraint failed'],
        ][$kind];

        try {
            DB::transaction($statement);
            $this->fail("expected the database to refuse: {$why}");
        } catch (QueryException $e) {
            $this->assertNotInstanceOf(UniqueConstraintViolationException::class, $e, $why);
            if (DB::getDriverName() === 'pgsql') {
                $this->assertSame($expected[0], $e->errorInfo[0] ?? null, "{$why}: ".$e->getMessage());
            } else {
                $this->assertStringContainsString($expected[1], $e->getMessage(), $why);
            }
        }
    }

    private function sqliteForeignKeysAreOn(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $this->assertSame(1, (int) DB::selectOne('PRAGMA foreign_keys')->foreign_keys, 'FK enforcement must be on');
        }
    }

    private function rawVehicle(array $override = []): array
    {
        return array_merge([
            'id' => (string) Str::uuid(), 'plate_no' => 'B '.(1000 + ++$this->plateSeq).' RAW', 'type' => 'box_truck', 'ownership' => 'own',
            'capacity_weight_kg' => 1000, 'eligible_cargo' => json_encode(['general']), 'created_at' => now(), 'updated_at' => now(),
        ], $override);
    }

    public function test_existing_vehicle_rows_need_no_new_data_and_details_round_trip(): void
    {
        $plain = Vehicle::factory()->create()->fresh();
        foreach (['brand', 'year', 'stnk_expires_on', 'odometer_km', 'home_depot_id', 'contract_to', 'updated_by', 'required_license_class'] as $column) {
            $this->assertNull($plain->{$column}, $column);
        }

        $depot = Location::factory()->warehouse()->create();
        $user = User::factory()->create();
        $vehicle = Vehicle::factory()->create([
            'brand' => 'Hino', 'model' => 'Dutro', 'year' => 2020, 'colour' => 'white', 'chassis_no' => 'CH1', 'engine_no' => 'EN1',
            'stnk_no' => 'S1', 'kir_no' => 'K1', 'insurance_policy_no' => 'P1',
            'stnk_expires_on' => '2027-01-31', 'kir_expires_on' => '2026-12-13', 'insurance_expires_on' => '2027-06-30', 'tax_due_on' => '2027-03-01',
            'fuel_type' => 'diesel', 'odometer_km' => 120500, 'odometer_read_on' => '2026-12-01', 'required_license_class' => 'B1',
            'home_depot_id' => $depot->id, 'gps_device_id' => 'GPS-9', 'vendor_name' => 'PT Sewa', 'contract_no' => 'C-1',
            'contract_from' => '2026-01-01', 'contract_to' => '2026-12-31', 'updated_by' => $user->id,
        ])->fresh();

        $this->assertSame(2020, $vehicle->year);
        $this->assertSame(120500, $vehicle->odometer_km);
        $this->assertSame('2026-12-13', $vehicle->kir_expires_on->toDateString());
        $this->assertSame($depot->id, $vehicle->homeDepot->id);
        $this->assertSame($user->id, $vehicle->updater->id);
    }

    public function test_vehicle_expiry_columns_are_indexed(): void
    {
        $indexed = collect(Schema::getIndexes('vehicles'))->map(fn ($i) => implode(',', $i['columns']))->all();
        foreach (['stnk_expires_on', 'kir_expires_on', 'insurance_expires_on'] as $column) {
            $this->assertContains($column, $indexed);
        }
        $this->assertContains('license_expires_on', collect(Schema::getIndexes('crew_members'))->map(fn ($i) => implode(',', $i['columns']))->all());
    }

    public function test_adding_the_detail_columns_keeps_the_vehicle_value_set_checks(): void
    {
        // Regression: on SQLite an ALTER with a foreign key rebuilds the table and drops enum CHECKs.
        $this->assertRefused(fn () => DB::table('vehicles')->insert($this->rawVehicle(['status' => 'flying'])), 'status', 'check');
        $this->assertRefused(fn () => DB::table('vehicles')->insert($this->rawVehicle(['ownership' => 'stolen'])), 'ownership', 'check');
        $this->assertRefused(fn () => DB::table('crew_members')->insert([
            'id' => (string) Str::uuid(), 'name' => 'x', 'role' => 'pilot', 'created_at' => now(), 'updated_at' => now(),
        ]), 'crew role', 'check');
    }

    public function test_home_depot_and_updated_by_are_restricted_foreign_keys_on_both_engines(): void
    {
        $this->sqliteForeignKeysAreOn();
        $depot = Location::factory()->warehouse()->create();
        $user = User::factory()->create();
        $vehicle = Vehicle::factory()->create(['home_depot_id' => $depot->id, 'updated_by' => $user->id]);

        $this->assertRefused(fn () => DB::table('locations')->where('id', $depot->id)->delete(), 'depot referenced by a vehicle', 'fk');
        $this->assertRefused(fn () => DB::table('users')->where('id', $user->id)->delete(), 'updated_by user', 'fk');
        $this->assertRefused(fn () => DB::table('vehicles')->insert($this->rawVehicle(['home_depot_id' => (string) Str::uuid()])), 'unknown depot', 'fk');
        $this->assertRefused(fn () => DB::table('vehicles')->insert($this->rawVehicle(['updated_by' => (string) Str::uuid()])), 'unknown updater', 'fk');
        $this->assertSame(1, DB::table('locations')->where('id', $depot->id)->count());
        $this->assertSame($depot->id, $vehicle->fresh()->homeDepot->id);

        // Once the vehicle lets go of them, they can be deleted.
        $vehicle->update(['home_depot_id' => null, 'updated_by' => null]);
        DB::table('locations')->where('id', $depot->id)->delete();
        DB::table('users')->where('id', $user->id)->delete();
        $this->assertSame(0, DB::table('locations')->where('id', $depot->id)->count());
    }

    public function test_vehicle_block_foreign_keys_restrict_deletes(): void
    {
        $this->sqliteForeignKeysAreOn();
        $user = User::factory()->create();
        $block = VehicleBlock::factory()->downtime()->cleared()->create(['created_by' => $user->id, 'cleared_by' => $user->id]);

        $this->assertRefused(fn () => DB::table('vehicles')->where('id', $block->vehicle_id)->delete(), 'vehicle with block history', 'fk');
        $this->assertRefused(fn () => DB::table('users')->where('id', $user->id)->delete(), 'creator/clearer', 'fk');
        $this->assertSame($user->id, $block->fresh()->creator->id);
        $this->assertSame($user->id, $block->fresh()->clearer->id);
        $this->assertRefused(fn () => VehicleBlock::factory()->create(['vehicle_id' => (string) Str::uuid()]), 'unknown vehicle', 'fk');
    }

    public function test_vehicle_block_value_sets_and_defaults(): void
    {
        $vehicle = Vehicle::factory()->create();
        $row = fn (array $o = []) => array_merge([
            'id' => (string) Str::uuid(), 'vehicle_id' => $vehicle->id, 'block_type' => 'downtime', 'starts_at' => now(),
            'reason' => 'x', 'origin' => 'manual', 'created_at' => now(), 'updated_at' => now(),
        ], $o);

        foreach (['block_type' => 'broken', 'origin' => 'robot'] as $column => $bad) {
            $this->assertRefused(fn () => DB::table('vehicle_blocks')->insert($row([$column => $bad])), "{$column}={$bad}", 'check');
        }
        $this->assertRefused(fn () => DB::table('vehicle_blocks')->insert($row(['reason' => null])), 'reason is required', 'notnull');
        $this->assertRefused(fn () => DB::table('vehicle_blocks')->insert($row(['starts_at' => null])), 'starts_at is required', 'notnull');

        $id = (string) Str::uuid();
        DB::table('vehicle_blocks')->insert($row(['id' => $id]));
        $stored = DB::table('vehicle_blocks')->where('id', $id)->first();
        $this->assertNull($stored->ends_at);
        $this->assertNull($stored->cleared_at);
        $this->assertNull($stored->trip_checklist_id);
    }

    public function test_active_scope_and_overlap_rule_use_half_open_intervals(): void
    {
        $vehicle = Vehicle::factory()->create();
        $open = VehicleBlock::factory()->downtime()->create(['vehicle_id' => $vehicle->id, 'starts_at' => '2026-12-10 00:00:00']);
        $bounded = VehicleBlock::factory()->create(['vehicle_id' => $vehicle->id, 'starts_at' => '2026-12-20 00:00:00', 'ends_at' => '2026-12-21 00:00:00']);
        $cleared = VehicleBlock::factory()->cleared()->create(['vehicle_id' => $vehicle->id, 'starts_at' => '2026-12-10 00:00:00']);

        $this->assertEqualsCanonicalizing([$open->id, $bounded->id], VehicleBlock::active()->pluck('id')->all());

        $at = fn (string $from, string $to) => VehicleBlock::overlapping(new \DateTimeImmutable($from), new \DateTimeImmutable($to))->pluck('id')->all();
        $this->assertSame([$open->id], $at('2026-12-11 08:00:00', '2026-12-11 12:00:00'), 'open block covers any later trip, cleared one is ignored');
        $this->assertSame([], $at('2026-12-01 08:00:00', '2026-12-10 00:00:00'), 'a trip ending exactly at starts_at does not overlap');
        $this->assertEqualsCanonicalizing([$open->id, $bounded->id], $at('2026-12-20 12:00:00', '2026-12-20 13:00:00'));
        $this->assertSame([$open->id], $at('2026-12-21 00:00:00', '2026-12-21 06:00:00'), 'a trip starting exactly at ends_at does not overlap (exclusive end)');
        $this->assertNotNull($cleared->fresh()->cleared_at);
    }

    public function test_attachments_cascade_with_the_vehicle_and_null_the_uploader(): void
    {
        $this->suspendHardening(); // T-046: this test exercises the migration as it was written
        // The FK actions asserted below are those of the migration in isolation (021 suspended); the deployed contract is in AttributionFkTest.
        $this->sqliteForeignKeysAreOn();
        $user = User::factory()->create();
        $attachment = VehicleAttachment::factory()->create(['uploaded_by' => $user->id, 'kind' => 'stnk']);
        $this->assertSame('stnk', $attachment->fresh()->kind->value);

        DB::table('users')->where('id', $user->id)->delete();
        $this->assertNull($attachment->fresh()->uploaded_by, 'SET NULL keeps the file record');

        DB::table('vehicles')->where('id', $attachment->vehicle_id)->delete();
        $this->assertSame(0, VehicleAttachment::count(), 'CASCADE removes attachments with the vehicle');
    }

    public function test_attachment_kind_set_and_required_columns(): void
    {
        $vehicle = Vehicle::factory()->create();
        $row = fn (array $o = []) => array_merge([
            'id' => (string) Str::uuid(), 'vehicle_id' => $vehicle->id, 'kind' => 'photo', 'file_path' => 'a/b.jpg', 'mime' => 'image/jpeg',
            'size_bytes' => 5, 'original_name' => 'b.jpg', 'created_at' => now(), 'updated_at' => now(),
        ], $o);

        $this->assertRefused(fn () => DB::table('vehicle_attachments')->insert($row(['kind' => 'selfie'])), 'kind', 'check');
        $this->assertRefused(fn () => DB::table('vehicle_attachments')->insert($row(['file_path' => null])), 'file_path', 'notnull');
        DB::table('vehicle_attachments')->insert($row(['size_bytes' => 5_000_000_000])); // bigint
        $this->assertSame(5_000_000_000, (int) DB::table('vehicle_attachments')->value('size_bytes'));
        $this->assertContains('vehicle_id,kind', collect(Schema::getIndexes('vehicle_attachments'))->map(fn ($i) => implode(',', $i['columns']))->all());
    }

    public function test_crew_columns_and_id_number_is_encrypted_at_rest_and_hidden(): void
    {
        $plain = CrewMember::factory()->create()->fresh();
        $this->assertNull($plain->license_class);
        $this->assertNull($plain->id_number);

        $crew = CrewMember::factory()->create([
            'license_class' => 'B1', 'license_expires_on' => '2027-02-01', 'id_number' => '3171234567890001', 'photo_path' => 'crew/1.jpg',
        ]);
        $fresh = $crew->fresh();
        $this->assertSame('3171234567890001', $fresh->id_number);
        $this->assertSame('2027-02-01', $fresh->license_expires_on->toDateString());

        $raw = DB::table('crew_members')->where('id', $crew->id)->value('id_number');
        $this->assertNotSame('3171234567890001', $raw);
        $this->assertStringNotContainsString('3171234567890001', $raw);
        $this->assertGreaterThan(100, strlen($raw), 'ciphertext is long: the column must be text');

        $this->assertArrayNotHasKey('id_number', $fresh->toArray());
        $this->assertStringNotContainsString('3171234567890001', $fresh->toJson());
    }

    public function test_crew_leaves_cascade_restrict_creator_and_default_columns(): void
    {
        $this->sqliteForeignKeysAreOn();
        $user = User::factory()->create();
        $leave = CrewLeave::factory()->create(['created_by' => $user->id]);
        $this->assertSame('2026-12-14', $leave->fresh()->from_date->toDateString());

        $this->assertRefused(fn () => DB::table('users')->where('id', $user->id)->delete(), 'leave creator', 'fk');
        $this->assertRefused(fn () => CrewLeave::factory()->create(['crew_member_id' => (string) Str::uuid()]), 'unknown crew member', 'fk');
        $this->assertRefused(fn () => CrewLeave::factory()->create(['from_date' => null]), 'from_date required', 'notnull');
        CrewLeave::factory()->create(['crew_member_id' => $leave->crew_member_id, 'reason' => null]); // reason optional, overlap allowed

        $this->assertContains('crew_member_id,from_date,to_date', collect(Schema::getIndexes('crew_leaves'))->map(fn ($i) => implode(',', $i['columns']))->all());

        DB::table('crew_members')->where('id', $leave->crew_member_id)->delete();
        $this->assertSame(0, CrewLeave::count(), 'CASCADE removes leaves with the crew member');
    }

    public function test_readiness_warning_open_unique_refuses_a_duplicate_and_allows_resolved_or_other_causes(): void
    {
        $trip = Trip::factory()->create();
        $resource = (string) Str::uuid();
        $make = fn (array $o = []) => TripReadinessWarning::factory()->create(array_merge(['trip_id' => $trip->id, 'resource_id' => $resource], $o));

        $first = $make();
        $this->assertSame(ReadinessResourceType::Vehicle, $first->fresh()->resource_type);

        try {
            DB::transaction(fn () => $make()); // savepoint: a refused statement aborts a PostgreSQL transaction
            $this->fail('a second open warning for the same trip, resource, code and document must be refused');
        } catch (UniqueConstraintViolationException) {
            $this->addToAssertionCount(1);
        }

        $make(['document' => 'stnk']);                                    // other document
        $make(['code' => 'VEHICLE_DOCUMENT_EXPIRING']);                   // other code
        $make(['resource_id' => (string) Str::uuid()]);                   // other resource
        TripReadinessWarning::factory()->create(['resource_id' => $resource]); // other trip
        $this->assertSame(5, TripReadinessWarning::count());

        // After resolving, the cause can be raised again (and resolved rows pile up freely).
        $first->update(['resolved_at' => now()]);
        $make();
        $make(['resolved_at' => now()]);
        $this->assertSame(7, TripReadinessWarning::count());
    }

    public function test_readiness_warning_cascades_with_the_trip_and_checks_its_resource_type_and_defaults(): void
    {
        $this->sqliteForeignKeysAreOn();
        $warning = TripReadinessWarning::factory()->create();
        DB::table('trips')->where('id', $warning->trip_id)->delete();
        $this->assertSame(0, TripReadinessWarning::count());

        $trip = Trip::factory()->create();
        $row = fn (array $o = []) => array_merge([
            'id' => (string) Str::uuid(), 'trip_id' => $trip->id, 'resource_type' => 'crew', 'resource_id' => (string) Str::uuid(),
            'code' => 'CREW_DOCUMENT_EXPIRED', 'document' => 'sim',
        ], $o);
        $this->assertRefused(fn () => DB::table('trip_readiness_warnings')->insert($row(['resource_type' => 'driver'])), 'resource_type', 'check');
        $this->assertRefused(fn () => DB::table('trip_readiness_warnings')->insert($row(['document' => null])), 'document is NOT NULL', 'notnull');

        $id = (string) Str::uuid();
        DB::table('trip_readiness_warnings')->insert($row(['id' => $id]));
        $stored = DB::table('trip_readiness_warnings')->where('id', $id)->first();
        $this->assertNotNull($stored->raised_at, 'raised_at defaults to now');
        $this->assertNull($stored->resolved_at);
        $this->assertNull($stored->expires_on);
    }

    public function test_readiness_warning_indexes_exist(): void
    {
        $columns = collect(Schema::getIndexes('trip_readiness_warnings'));
        $this->assertContains('trip_id', $columns->map(fn ($i) => implode(',', $i['columns']))->all());
        $this->assertContains('resolved_at,raised_at', $columns->map(fn ($i) => implode(',', $i['columns']))->all());
        $open = $columns->firstWhere('name', 'uq_trw_open');
        $this->assertNotNull($open);
        $this->assertTrue($open['unique']);
        $this->assertSame(['trip_id', 'resource_id', 'code', 'document'], $open['columns']);
    }

    public function test_shifts_are_seeded_and_codes_are_unique(): void
    {
        $shifts = Shift::orderBy('code')->get();
        $this->assertSame(['1', '2', '3'], $shifts->pluck('code')->all());
        $this->assertSame(['06:00:00', '14:00:00'], [$shifts[0]->starts_at, $shifts[0]->ends_at]);
        $this->assertSame(['22:00:00', '06:00:00'], [$shifts[2]->starts_at, $shifts[2]->ends_at]);
        $this->assertSame([false, false, true], $shifts->map->crossesMidnight()->all());
        $this->assertTrue(Shift::factory()->overnight()->create()->crossesMidnight());

        $this->expectException(UniqueConstraintViolationException::class);
        Shift::factory()->create(['code' => '1']);
    }

    public function test_shift_is_active_defaults_to_true_in_the_database(): void
    {
        $id = (string) Str::uuid();
        DB::table('shifts')->insert(['id' => $id, 'code' => 'RAW', 'label' => 'raw', 'starts_at' => '08:00:00', 'ends_at' => '09:00:00', 'created_at' => now(), 'updated_at' => now()]);
        $this->assertEquals(1, DB::table('shifts')->where('id', $id)->value('is_active'));
    }

    public function test_settings_are_seeded_with_the_documented_defaults(): void
    {
        $this->assertSame(30, AppSetting::find('document_warning_days')->value);
        $this->assertSame(3, AppSetting::find('checkin_opens_hours_before')->value);
        $this->assertSame('01:00', AppSetting::find('daily_recheck_time')->value);
        $this->assertFalse(AppSetting::find('checklist_critical_default')->value, '011 leaves it unseeded; 017 seeds false (T-043, PO decision 2026-12-12)');
        $this->assertNotNull(AppSetting::find('document_warning_days')->updated_at);
    }

    public function test_seeding_again_never_overwrites_an_edited_value(): void
    {
        $migration = require database_path('migrations/2026_12_05_110000_011_add_vehicle_detail_and_blocks.php');
        AppSetting::find('document_warning_days')->update(['value' => 45]);
        Shift::where('code', '1')->update(['label' => 'Pagi']);

        $migration->seedDefaults();

        $this->assertSame(45, AppSetting::find('document_warning_days')->value);
        $this->assertSame('Pagi', Shift::where('code', '1')->value('label'));
        $this->assertSame(3, Shift::count());
        $this->assertSame(4, AppSetting::count(), '011 seeds three keys, 017 the fourth (checklist_critical_default)');
    }

    public function test_app_settings_key_is_unique_and_updated_by_is_restricted(): void
    {
        $this->sqliteForeignKeysAreOn();
        $user = User::factory()->create();
        AppSetting::create(['key' => 'custom_key', 'value' => ['a' => 1], 'updated_by' => $user->id]);
        $this->assertSame(['a' => 1], AppSetting::find('custom_key')->value);

        $this->assertRefused(fn () => DB::table('users')->where('id', $user->id)->delete(), 'settings editor', 'fk');
        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('app_settings')->insert(['key' => 'custom_key', 'value' => '1']);
    }
}
