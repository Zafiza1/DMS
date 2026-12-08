<?php

namespace Tests\Feature;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Planning\Constraints\ConstraintViolation;
use App\Domain\Planning\Constraints\PlanConstraintChecker;
use App\Domain\Planning\Constraints\ViolationCode;
use App\Domain\Planning\Models\CargoCompatibilityRule;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Shipment;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;
use App\Domain\Planning\Models\TripJob;
use App\Domain\Requests\Enums\CargoClass;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * T-034: constraint rule matrix (FR-013/014, APR-0005 D-05). The seeded strict defaults decide every pair of
 * cargo classes (only general + fragile may share a trip) and every class against a vehicle's eligible_cargo.
 */
class CargoRuleMatrixTest extends TestCase
{
    use RefreshDatabase;

    /** Every class, so a mixed trip is judged on the pair rule alone. */
    private const ALL_CLASSES = ['general', 'pressurized_gas', 'liquid_gas', 'hazardous', 'fragile'];

    private DistributionPlan $plan;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
        $this->plan = DistributionPlan::factory()->create();
    }

    /** @param  string[]  $classes one shipment (one request) per class, all on one trip */
    private function tripCarrying(array $classes, array $eligible): Trip
    {
        $vehicle = Vehicle::factory()->create(['capacity_weight_kg' => 100000, 'capacity_volume_m3' => 1000, 'eligible_cargo' => $eligible]);
        $trip = Trip::factory()->for($this->plan, 'plan')->create([
            'code' => 'TRIP-M'.(++$this->seq), 'vehicle_id' => $vehicle->id, 'trip_date' => '2026-12-10', 'shift' => 'pagi',
            'scheduled_depart_at' => '2026-12-10 07:00:00',
        ]);
        TripCrew::create(['trip_id' => $trip->id, 'crew_member_id' => CrewMember::factory()->create()->id, 'role' => 'driver']);

        foreach (array_values($classes) as $i => $class) {
            $request = DistributionRequest::factory()->withCargo(10, $class, 100)->create()->fresh(['items', 'locations']);
            $shipment = Shipment::factory()->for($this->plan, 'plan')->for($request, 'request')->create([
                'seq' => $this->seq * 10 + $i,
                'planned_qty' => [['request_item_id' => $request->items->first()->id, 'qty' => 10]],
            ]);
            TripJob::create(['trip_id' => $trip->id, 'shipment_id' => $shipment->id, 'distribution_request_id' => $request->id, 'seq' => $i + 1]);
        }

        return $trip;
    }

    /** @return Collection<int, ConstraintViolation> */
    private function violations(): Collection
    {
        return app(PlanConstraintChecker::class)->check($this->plan->fresh());
    }

    /**
     * Every ordered pair of different classes, both orders, so normalisation of the pair is exercised too.
     *
     * @return array<string, array{0: string, 1: string, 2: bool}> first class, second class, mixing is blocked
     */
    public static function classPairs(): array
    {
        $cases = [];
        foreach (self::ALL_CLASSES as $a) {
            foreach (self::ALL_CLASSES as $b) {
                if ($a === $b) {
                    continue;
                }
                $allowed = in_array([$a, $b], [['general', 'fragile'], ['fragile', 'general']], true);
                $cases["{$a} + {$b}"] = [$a, $b, ! $allowed];
            }
        }

        return $cases;
    }

    #[DataProvider('classPairs')]
    public function test_seeded_rule_table_decides_whether_two_classes_may_share_a_trip(string $first, string $second, bool $blocked): void
    {
        $this->tripCarrying([$first, $second], self::ALL_CLASSES);

        $found = $this->violations()->where('code', ViolationCode::CARGO_INCOMPATIBLE);

        if ($blocked) {
            $this->assertCount(1, $found, "{$first} + {$second} must be blocked by the strict defaults");
            $this->assertSame('error', $found->first()->severity->value);
        } else {
            $this->assertCount(0, $found, "{$first} + {$second} is the one allowed mix");
        }
        $this->assertNotContains(ViolationCode::CARGO_NOT_ELIGIBLE, $this->violations()->pluck('code'));
    }

    /** @return array<string, array{0: string}> */
    public static function eachClass(): array
    {
        return array_combine(self::ALL_CLASSES, array_map(fn ($c) => [$c], self::ALL_CLASSES));
    }

    #[DataProvider('eachClass')]
    public function test_a_class_never_conflicts_with_itself_even_across_many_requests(string $class): void
    {
        $this->tripCarrying([$class, $class, $class], [$class]);

        $this->assertSame([], $this->violations()->pluck('code')->all());
    }

    /** @return array<string, array{0: string, 1: string[]}> */
    public static function eligibility(): array
    {
        $vehicles = [
            'pickup (general)' => ['general'],
            'box truck (general, fragile)' => ['general', 'fragile'],
            'gas truck (general, pressurized, liquid)' => ['general', 'pressurized_gas', 'liquid_gas'],
            'hazmat truck (hazardous only)' => ['hazardous'],
            'all-rounder' => self::ALL_CLASSES,
            'registered for nothing' => [],
        ];

        $cases = [];
        foreach ($vehicles as $label => $eligible) {
            foreach (self::ALL_CLASSES as $class) {
                $cases["{$class} on {$label}"] = [$class, $eligible];
            }
        }

        return $cases;
    }

    /** @param  string[]  $eligible */
    #[DataProvider('eligibility')]
    public function test_cargo_not_eligible_exactly_when_the_vehicle_is_not_registered_for_the_class(string $class, array $eligible): void
    {
        $this->tripCarrying([$class], $eligible);

        $codes = $this->violations()->pluck('code');

        if (in_array($class, $eligible, true)) {
            $this->assertNotContains(ViolationCode::CARGO_NOT_ELIGIBLE, $codes);
        } else {
            $this->assertContains(ViolationCode::CARGO_NOT_ELIGIBLE, $codes);
        }
        $this->assertNotContains(ViolationCode::CARGO_INCOMPATIBLE, $codes, 'a single class has no pair to conflict');
    }

    public function test_eligibility_and_compatibility_are_judged_independently_on_a_mixed_trip(): void
    {
        // Registered for gas only: hazardous is not eligible AND hazardous + gas is a blocked mix.
        $this->tripCarrying(['pressurized_gas', 'hazardous'], ['pressurized_gas']);

        $codes = $this->violations()->pluck('code');
        $this->assertContains(ViolationCode::CARGO_NOT_ELIGIBLE, $codes);
        $this->assertContains(ViolationCode::CARGO_INCOMPATIBLE, $codes);
    }

    public function test_classes_on_separate_trips_never_conflict(): void
    {
        $this->tripCarrying(['pressurized_gas'], ['pressurized_gas']);
        $this->tripCarrying(['liquid_gas'], ['liquid_gas']);
        $this->tripCarrying(['hazardous'], ['hazardous']);

        $this->assertSame([], $this->violations()->pluck('code')->all());
    }

    public function test_one_blocked_pair_on_a_trip_of_three_classes_is_enough_to_block(): void
    {
        $this->tripCarrying(['general', 'fragile', 'hazardous'], self::ALL_CLASSES);

        $found = $this->violations()->where('code', ViolationCode::CARGO_INCOMPATIBLE);
        $this->assertGreaterThanOrEqual(1, $found->count());
        $this->assertTrue($found->every->isError());
    }

    public function test_the_rules_api_exposes_the_strict_defaults_to_a_manager(): void
    {
        $manager = User::where('email', 'manager@dms.local')->firstOrFail();

        $rows = collect($this->actingAs($manager)->getJson('/api/v1/cargo-rules')->assertOk()->assertJsonCount(10, 'data')->json('data'));

        $allowed = $rows->where('isAllowed', true);
        $this->assertCount(1, $allowed);
        $this->assertSame(['fragile', 'general'], collect($allowed->first()['pair'])->sort()->values()->all());
        $this->assertCount(10, $rows->where('isProvisional', true), 'all defaults await HSE sign-off');
    }

    public function test_every_rule_row_in_the_database_agrees_with_what_the_engine_enforces(): void
    {
        foreach (CargoCompatibilityRule::all() as $rule) {
            $this->assertSame($rule->is_allowed, CargoCompatibilityRule::allows($rule->class_a, $rule->class_b));
            $this->assertSame($rule->is_allowed, CargoCompatibilityRule::allows($rule->class_b, $rule->class_a));
        }

        foreach (CargoClass::cases() as $class) {
            $this->assertTrue(CargoCompatibilityRule::allows($class, $class));
        }
    }
}
