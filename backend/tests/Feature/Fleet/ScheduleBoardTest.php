<?php

namespace Tests\Feature\Fleet;

use App\Domain\Fleet\Models\CrewLeave;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Shift;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Models\VehicleBlock;
use App\Domain\Fleet\Schedule\ScheduleBoard;
use App\Domain\Locations\Models\Location;
use App\Domain\Planning\Constraints\PlanConstraintChecker;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;

/** T-069: schedule board (FR-024..024b, SYSTEM-FLOW §7.1, API-SPEC 5.2 `GET /schedule-board`). */
class ScheduleBoardTest extends VehicleTestCase
{
    private const RANGE = 'from=2026-12-14&to=2026-12-20';

    private function trip(Vehicle $vehicle, string $planStatus, string $date, ?string $shift, string $code, ?DistributionPlan $plan = null): Trip
    {
        $plan ??= DistributionPlan::factory()->create(['status' => $planStatus]);

        return Trip::factory()->create(['plan_id' => $plan->id, 'vehicle_id' => $vehicle->id, 'trip_date' => $date, 'shift' => $shift, 'code' => $code]);
    }

    /** @return array<string, mixed> */
    private function board(string $query = self::RANGE, string $role = 'supervisor'): array
    {
        return $this->as($role)->getJson('/api/v1/schedule-board?'.$query)->assertOk()->json('data');
    }

    /** @return array<string, mixed> */
    private function rowOf(array $board, string $id): array
    {
        return collect($board['rows'])->firstWhere('resourceId', $id) ?? $this->fail("no row for {$id}");
    }

    public function test_rows_and_entries(): void
    {
        Shift::factory()->create(['code' => 'S1', 'starts_at' => '06:00:00', 'ends_at' => '14:00:00']);
        $vehicle = Vehicle::factory()->create(['plate_no' => 'B 1 SB']);
        $driver = CrewMember::factory()->create(['name' => 'Budi Board']);
        $trip = $this->trip($vehicle, 'active', '2026-12-15', 'S1', 'TRIP-SB1');
        TripCrew::create(['trip_id' => $trip->id, 'crew_member_id' => $driver->id, 'role' => 'driver']);
        $this->trip($vehicle, 'active', '2026-12-25', 'S1', 'TRIP-OUT'); // outside the range

        $board = $this->board();

        $row = $this->rowOf($board, $vehicle->id);
        $this->assertSame(['vehicle', 'B 1 SB'], [$row['resourceType'], $row['label']]);
        $this->assertCount(1, $row['entries']);
        $entry = $row['entries'][0];
        $this->assertSame(['trip', 'TRIP-SB1', 'active', false, 'S1'], [$entry['kind'], $entry['tripCode'], $entry['planStatus'], $entry['tentative'], $entry['shift']]);
        $this->assertStringStartsWith('2026-12-15T06:00:00', $entry['from']);
        $this->assertStringStartsWith('2026-12-15T14:00:00', $entry['to']);

        $crewRow = $this->rowOf($board, $driver->id);
        $this->assertSame(['crew', 'Budi Board', 'driver'], [$crewRow['resourceType'], $crewRow['label'], $crewRow['crewRole']]);
        $this->assertSame('TRIP-SB1', $crewRow['entries'][0]['tripCode']);
        $this->assertSame([], $board['clashes']);
    }

    public function test_tentative_draft(): void
    {
        $vehicle = Vehicle::factory()->create();
        $this->trip($vehicle, 'draft', '2026-12-15', 'S1', 'TRIP-DRAFT');
        $this->trip($vehicle, 'pending_approval', '2026-12-16', 'S1', 'TRIP-SUB');
        $this->trip($vehicle, 'cancelled', '2026-12-17', 'S1', 'TRIP-CANCELLED');
        $this->trip($vehicle, 'superseded', '2026-12-18', 'S1', 'TRIP-SUPERSEDED');

        $entries = collect($this->rowOf($this->board(), $vehicle->id)['entries'])->keyBy('tripCode');

        $this->assertSame(['TRIP-DRAFT', 'TRIP-SUB'], $entries->keys()->all(), 'cancelled and superseded plans hold nothing');
        $this->assertTrue($entries['TRIP-DRAFT']['tentative']);
        $this->assertFalse($entries['TRIP-SUB']['tentative']);
    }

    public function test_clash_severity(): void
    {
        $vehicle = Vehicle::factory()->create();
        $this->trip($vehicle, 'active', '2026-12-15', 'S1', 'TRIP-A');
        $this->trip($vehicle, 'pending_approval', '2026-12-15', 'S1', 'TRIP-B'); // both committed: error
        $this->trip($vehicle, 'draft', '2026-12-16', null, 'TRIP-C');            // whole day vs committed: warning
        $this->trip($vehicle, 'active', '2026-12-16', 'S2', 'TRIP-D');
        $this->trip($vehicle, 'active', '2026-12-17', 'S1', 'TRIP-E');            // other shift: no clash
        $this->trip($vehicle, 'active', '2026-12-17', 'S2', 'TRIP-F');

        $clashes = collect($this->board()['clashes'])->where('resourceId', $vehicle->id)
            ->mapWithKeys(fn ($c) => [$c['a']['tripCode'].'|'.$c['b']['tripCode'] => $c['severity']]);

        $this->assertEquals(['TRIP-A|TRIP-B' => 'error', 'TRIP-C|TRIP-D' => 'warning'], $clashes->sortKeys()->all());
    }

    public function test_blocks_and_leave_shown(): void
    {
        $vehicle = Vehicle::factory()->create(['kir_expires_on' => '2026-12-17']);
        VehicleBlock::factory()->create(['vehicle_id' => $vehicle->id, 'starts_at' => '2026-12-15 00:00:00', 'ends_at' => '2026-12-17 00:00:00', 'reason' => 'Servis rem']);
        VehicleBlock::factory()->cleared()->create(['vehicle_id' => $vehicle->id, 'starts_at' => '2026-12-14 00:00:00']);
        $member = CrewMember::factory()->create(['license_expires_on' => '2027-06-01']);
        CrewLeave::factory()->create(['crew_member_id' => $member->id, 'from_date' => '2026-12-18', 'to_date' => '2026-12-19', 'reason' => 'urusan keluarga']);

        $board = $this->board();

        $blocks = collect($this->rowOf($board, $vehicle->id)['entries'])->where('kind', 'block')->values();
        $this->assertSame(['maintenance', 'not_ready'], $blocks->pluck('blockType')->all(), 'cleared blocks are not shown');
        $this->assertSame('Servis rem', $blocks[0]['reason']);
        $this->assertStringStartsWith('2026-12-18T00:00:00', $blocks[1]['from'], 'KIR valid through 17 Dec inclusive');
        $this->assertStringContainsString('KIR', $blocks[1]['reason']);

        $leave = $this->rowOf($board, $member->id)['entries'];
        $this->assertCount(1, $leave);
        $this->assertSame(['block', 'leave', null], [$leave[0]['kind'], $leave[0]['blockType'], $leave[0]['reason']], 'leave reason is not shown');
        $this->assertStringStartsWith('2026-12-18T00:00:00', $leave[0]['from']);
        $this->assertStringStartsWith('2026-12-20T00:00:00', $leave[0]['to']);
    }

    public function test_filters(): void
    {
        $own = Vehicle::factory()->create(['type' => 'cylinder_truck', 'ownership' => 'own']);
        $rented = Vehicle::factory()->create(['type' => 'cylinder_truck', 'ownership' => 'rental']);
        $blocked = Vehicle::factory()->create(['type' => 'box_truck', 'ownership' => 'own']);
        VehicleBlock::factory()->create(['vehicle_id' => $blocked->id]);
        $retired = Vehicle::factory()->create(['status' => 'retired']);
        $driver = CrewMember::factory()->create(['role' => 'driver']);
        $helper = CrewMember::factory()->create(['role' => 'helper']);

        $ids = fn (string $q) => collect($this->board(self::RANGE.'&'.$q)['rows'])->pluck('resourceId')->all();

        $this->assertEqualsCanonicalizing([$own->id], array_intersect($ids('resource=vehicle&ownership=own&vehicleType=cylinder_truck'), [$own->id, $rented->id, $blocked->id]));
        $this->assertSame([$blocked->id], array_values(array_intersect($ids('resource=vehicle&readiness=blocked'), [$own->id, $rented->id, $blocked->id])));
        $this->assertNotContains($retired->id, $ids('resource=vehicle'));
        $crewOnly = $ids('resource=crew&crewRole=helper');
        $this->assertContains($helper->id, $crewOnly);
        $this->assertNotContains($driver->id, $crewOnly);
        $this->assertNotContains($own->id, $crewOnly);
        $this->assertNotContains($helper->id, $ids('resource=vehicle'));

        $this->as('supervisor')->getJson('/api/v1/schedule-board?'.self::RANGE.'&readiness=broken&crewRole=crew&resource=all')
            ->assertStatus(422)->assertJsonPath('error.code', 'VALIDATION_FAILED');
        $this->as('supervisor')->getJson('/api/v1/schedule-board?from=2026-12-20&to=2026-12-14')->assertStatus(422);
        $this->as('supervisor')->getJson('/api/v1/schedule-board?from=14-12-2026&to=2026-12-20')->assertStatus(422);
    }

    public function test_readiness_and_depot_filters(): void
    {
        // T-069 QA F2: ready / not_ready / blocked use Vehicle::scopeReadiness at `from`; depotId filters home_depot_id.
        $depot = Location::factory()->warehouse()->create();
        $ready = Vehicle::factory()->create(['home_depot_id' => $depot->id, 'stnk_expires_on' => '2027-06-01']);
        $expired = Vehicle::factory()->create(['stnk_expires_on' => '2026-12-13']);
        $blocked = Vehicle::factory()->create();
        VehicleBlock::factory()->create(['vehicle_id' => $blocked->id]);
        $mine = [$ready->id, $expired->id, $blocked->id];
        $ids = fn (string $q) => array_values(array_intersect(collect($this->board(self::RANGE.'&resource=vehicle&'.$q)['rows'])->pluck('resourceId')->all(), $mine));

        $this->assertSame([$ready->id], $ids('readiness=ready'));
        $this->assertSame([$expired->id], $ids('readiness=not_ready'));
        $this->assertSame([$blocked->id], $ids('readiness=blocked'));
        $this->assertSame([$ready->id], $ids("depotId={$depot->id}"));
    }

    public function test_crew_clash_not_ready_and_trip_without_vehicle(): void
    {
        $member = CrewMember::factory()->create(['license_expires_on' => '2026-12-16']);
        $a = Trip::factory()->create(['plan_id' => DistributionPlan::factory()->create(['status' => 'active'])->id, 'vehicle_id' => null, 'trip_date' => '2026-12-15', 'shift' => 'S1', 'code' => 'TRIP-CREW-A']);
        $b = Trip::factory()->create(['plan_id' => DistributionPlan::factory()->create(['status' => 'pending_approval'])->id, 'vehicle_id' => null, 'trip_date' => '2026-12-15', 'shift' => null, 'code' => 'TRIP-CREW-B']);
        foreach ([$a, $b] as $t) {
            TripCrew::create(['trip_id' => $t->id, 'crew_member_id' => $member->id, 'role' => 'driver']);
        }

        $board = $this->board(self::RANGE.'&resource=crew');

        $entries = collect($this->rowOf($board, $member->id)['entries']);
        $this->assertSame(['TRIP-CREW-A', 'TRIP-CREW-B'], $entries->where('kind', 'trip')->pluck('tripCode')->sort()->values()->all());
        $notReady = $entries->firstWhere('blockType', 'not_ready');
        $this->assertStringStartsWith('2026-12-17T00:00:00', $notReady['from'], 'SIM valid through 16 Dec inclusive');
        $clash = collect($board['clashes'])->firstWhere('resourceId', $member->id);
        $this->assertSame(['crew', 'error'], [$clash['resourceType'], $clash['severity']], 'both plans committed');
    }

    public function test_midnight_shift_and_planned_return_shape_the_interval(): void
    {
        Shift::factory()->overnight()->create(['code' => 'N3']);
        $vehicle = Vehicle::factory()->create();
        $this->trip($vehicle, 'active', '2026-12-15', 'N3', 'TRIP-NIGHT');
        $long = $this->trip($vehicle, 'active', '2026-12-17', null, 'TRIP-LONG');
        $long->update(['planned_return_at' => '2026-12-18 10:00:00']);

        $entries = collect($this->rowOf($this->board(), $vehicle->id)['entries'])->keyBy('tripCode');

        $this->assertStringStartsWith('2026-12-15T22:00:00', $entries['TRIP-NIGHT']['from']);
        $this->assertStringStartsWith('2026-12-16T06:00:00', $entries['TRIP-NIGHT']['to'], 'crosses midnight');
        $this->assertStringStartsWith('2026-12-17T00:00:00', $entries['TRIP-LONG']['from']);
        $this->assertStringStartsWith('2026-12-18T17:00:00+07:00', $entries['TRIP-LONG']['to'], 'planned_return_at wins');
    }

    public function test_row_cap_sets_truncated(): void
    {
        Vehicle::factory()->count(ScheduleBoard::MAX_ROWS + 1 - Vehicle::where('status', '!=', 'retired')->count())->create();

        $response = $this->as('supervisor')->getJson('/api/v1/schedule-board?'.self::RANGE.'&resource=vehicle')->assertOk();

        $this->assertCount(ScheduleBoard::MAX_ROWS, $response->json('data.rows'));
        $response->assertJsonPath('meta.truncated', true)->assertJsonPath('meta.maxRows', ScheduleBoard::MAX_ROWS);
        $this->as('supervisor')->getJson('/api/v1/schedule-board?'.self::RANGE.'&resource=crew')->assertJsonPath('meta.truncated', false);
    }

    /** @return array<string, array{string, string}> */
    public static function invalidInputs(): array
    {
        return [
            'from missing' => ['to=2026-12-20', 'from'],
            'to missing' => ['from=2026-12-14', 'to'],
            'from format' => ['from=14-12-2026&to=2026-12-20', 'from'],
            'to before from' => ['from=2026-12-20&to=2026-12-14', 'to'],
            'view' => [self::RANGE.'&view=month', 'view'],
            'resource' => [self::RANGE.'&resource=all', 'resource'],
            'ownership' => [self::RANGE.'&ownership=leased', 'ownership'],
            'depotId' => [self::RANGE.'&depotId=not-a-uuid', 'depotId'],
            'readiness' => [self::RANGE.'&readiness=broken', 'readiness'],
            'crewRole' => [self::RANGE.'&crewRole=crew', 'crewRole'],
            'vehicleType' => [self::RANGE.'&vehicleType='.str_repeat('x', 41), 'vehicleType'],
        ];
    }

    #[DataProvider('invalidInputs')]
    public function test_each_invalid_input_is_422(string $query, string $field): void
    {
        $this->as('supervisor')->getJson('/api/v1/schedule-board?'.$query)
            ->assertStatus(422)->assertJsonPath('error.code', 'VALIDATION_FAILED')->assertJsonValidationErrors([$field]);
    }

    public function test_range_limit(): void
    {
        $this->as('supervisor')->getJson('/api/v1/schedule-board?from=2026-12-01&to=2026-12-14')->assertOk();

        $this->as('supervisor')->getJson('/api/v1/schedule-board?from=2026-12-01&to=2026-12-15')
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'RANGE_TOO_LARGE')
            ->assertJsonPath('error.details.0.field', 'to');
    }

    public function test_same_result_as_validator(): void
    {
        $vehicle = Vehicle::factory()->create();
        $member = CrewMember::factory()->create();
        $committed = $this->trip($vehicle, 'active', '2026-12-15', 'S1', 'TRIP-COMMITTED');
        $draftPlan = DistributionPlan::factory()->create(['status' => 'draft']);
        $clashing = $this->trip($vehicle, 'draft', '2026-12-15', null, 'TRIP-WHOLE-DAY', $draftPlan);
        $clear = $this->trip($vehicle, 'draft', '2026-12-16', 'S2', 'TRIP-OTHER-DAY', $draftPlan);
        foreach ([$committed, $clear] as $t) {
            TripCrew::create(['trip_id' => $t->id, 'crew_member_id' => $member->id, 'role' => 'driver']);
        }
        TripCrew::create(['trip_id' => $clashing->id, 'crew_member_id' => $member->id, 'role' => 'driver']);

        $violations = app(PlanConstraintChecker::class)->check($draftPlan->fresh())
            ->filter(fn ($v) => in_array($v->code, ['VEHICLE_DOUBLE_BOOKED', 'VEHICLE_TENTATIVELY_BOOKED', 'CREW_DOUBLE_BOOKED', 'CREW_TENTATIVELY_BOOKED'], true));
        $validatorPairs = $violations->map(fn ($v) => [str_starts_with($v->code, 'VEHICLE') ? 'vehicle' : 'crew', collect([$v->entityCode, $v->context['other_trip']])->sort()->implode('|')])
            ->unique(fn ($p) => implode('#', $p))->sort()->values()->all();

        $boardPairs = collect($this->board()['clashes'])->whereIn('resourceId', [$vehicle->id, $member->id])
            ->map(fn ($c) => [$c['resourceType'], collect([$c['a']['tripCode'], $c['b']['tripCode']])->sort()->implode('|')])
            ->sort()->values()->all();

        $this->assertNotEmpty($validatorPairs);
        $this->assertEquals($validatorPairs, $boardPairs);
        $this->assertEquals([['crew', 'TRIP-COMMITTED|TRIP-WHOLE-DAY'], ['vehicle', 'TRIP-COMMITTED|TRIP-WHOLE-DAY']], $boardPairs);
    }

    public function test_codes_are_redacted_for_non_builders(): void
    {
        $vehicle = Vehicle::factory()->create();
        $this->trip($vehicle, 'active', '2026-12-15', 'S1', 'TRIP-SECRET');
        $this->trip($vehicle, 'draft', '2026-12-15', 'S1', 'TRIP-SECRET-2');

        foreach (['superadmin' => true, 'distadmin' => true, 'supervisor' => false, 'manager' => false] as $role => $redacted) {
            $response = $this->as($role)->getJson('/api/v1/schedule-board?'.self::RANGE)->assertOk();
            $entry = $this->rowOf($response->json('data'), $vehicle->id)['entries'][0];
            $clash = collect($response->json('data.clashes'))->firstWhere('resourceId', $vehicle->id);
            if ($redacted) {
                $this->assertStringNotContainsString('TRIP-SECRET', $response->getContent(), $role);
                $this->assertNull($entry['tripId']);
                $this->assertNull($entry['planCode']);
                $this->assertNull($clash['a']['planId']);
                $this->assertSame('active', $entry['planStatus']);
            } else {
                $this->assertSame('TRIP-SECRET', $entry['tripCode'], $role);
                $this->assertNotNull($clash['b']['planCode']);
            }
        }
    }

    public function test_all_four_web_roles_read_and_field_roles_are_refused(): void
    {
        foreach (['superadmin', 'manager', 'supervisor', 'distadmin'] as $role) {
            $this->as($role)->getJson('/api/v1/schedule-board?'.self::RANGE)->assertOk();
        }
        foreach (['driver', 'helper'] as $role) {
            $this->as($role)->getJson('/api/v1/schedule-board?'.self::RANGE)->assertForbidden();
        }
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/schedule-board?'.self::RANGE)->assertUnauthorized();
    }

    public function test_query_count_does_not_grow_with_rows(): void
    {
        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->board();
            $n = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $n;
        };
        $seed = function (int $n): void {
            for ($i = 0; $i < $n; $i++) {
                $vehicle = Vehicle::factory()->create(['stnk_expires_on' => '2026-12-16']);
                $member = CrewMember::factory()->create();
                $trip = $this->trip($vehicle, $i % 2 ? 'draft' : 'active', '2026-12-15', 'S1', "TRIP-QC-{$n}-{$i}");
                TripCrew::create(['trip_id' => $trip->id, 'crew_member_id' => $member->id, 'role' => 'driver']);
                VehicleBlock::factory()->create(['vehicle_id' => $vehicle->id, 'starts_at' => '2026-12-16 00:00:00', 'ends_at' => '2026-12-17 00:00:00']);
                CrewLeave::factory()->create(['crew_member_id' => $member->id, 'from_date' => '2026-12-18', 'to_date' => '2026-12-18']);
            }
        };

        $seed(1);
        $small = $count();
        $seed(8);
        $large = $count();

        $this->assertSame($small, $large, 'queries must not depend on the number of rows');
        $this->assertLessThanOrEqual(20, $large);
    }
}
