<?php

namespace Tests\Feature\Fleet;

use App\Domain\Fleet\Models\CrewLeave;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Models\VehicleBlock;
use App\Domain\Planning\Constraints\EligibilityRules;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** T-066 (FR-025): eligibility matrix, one row per code and severity (API-SPEC 4a B). */
class EligibilityRulesTest extends TestCase
{
    use RefreshDatabase;

    private const DAY = '2026-12-20';

    private function trip(?Vehicle $vehicle = null, ?CrewMember $driver = null, array $attrs = []): Trip
    {
        $trip = Trip::factory()->for(DistributionPlan::factory()->create(), 'plan')->create($attrs + [
            'vehicle_id' => ($vehicle ?? Vehicle::factory()->create())->id,
            'trip_date' => self::DAY,
            'scheduled_depart_at' => self::DAY.' 07:00:00',
        ]);
        TripCrew::create(['trip_id' => $trip->id, 'crew_member_id' => ($driver ?? $this->driver())->id, 'role' => 'driver']);

        return $trip->fresh(['vehicle', 'crew.member']);
    }

    private function driver(array $attrs = []): CrewMember
    {
        return CrewMember::factory()->create($attrs + ['license_class' => 'B2', 'license_expires_on' => '2027-12-31']);
    }

    /** @return array<string, string> code => severity, for the trip */
    private function findings(Trip $trip): array
    {
        return app(EligibilityRules::class)->check($trip)->mapWithKeys(fn ($v) => [$v->code => $v->severity->value])->all();
    }

    public function test_clean_trip_has_no_findings(): void
    {
        $this->assertSame([], $this->findings($this->trip()));
    }

    public function test_vehicle_documents_expired_before_the_trip_date_is_an_error_per_document(): void
    {
        foreach (['stnk_expires_on' => 'stnk', 'kir_expires_on' => 'kir', 'insurance_expires_on' => 'insurance', 'contract_to' => 'contract'] as $column => $doc) {
            $vehicle = Vehicle::factory()->create([$column => '2026-12-19']);
            $violations = app(EligibilityRules::class)->check($this->trip($vehicle));

            $this->assertSame(['VEHICLE_DOCUMENT_EXPIRED'], $violations->pluck('code')->all(), $doc);
            $this->assertSame($doc, $violations->first()->context['document']);
            $this->assertTrue($violations->first()->isError());
        }
    }

    public function test_document_valid_through_its_expiry_date_inclusive(): void
    {
        $vehicle = Vehicle::factory()->create(['stnk_expires_on' => self::DAY]);

        $this->assertSame(['DOCUMENT_EXPIRING' => 'warning'], $this->findings($this->trip($vehicle)));
    }

    public function test_multi_day_trip_checks_the_last_date(): void
    {
        $vehicle = Vehicle::factory()->create(['kir_expires_on' => '2026-12-21']);
        $trip = $this->trip($vehicle, null, ['planned_return_at' => '2026-12-22 18:00:00']);

        $this->assertSame(['VEHICLE_DOCUMENT_EXPIRED' => 'error'], $this->findings($trip));
    }

    public function test_expiring_within_the_warning_window_is_a_warning_and_beyond_it_is_clean(): void
    {
        $inside = Vehicle::factory()->create(['insurance_expires_on' => '2027-01-19']); // 30 days after the trip
        $outside = Vehicle::factory()->create(['insurance_expires_on' => '2027-01-20']); // 31 days

        $this->assertSame(['DOCUMENT_EXPIRING' => 'warning'], $this->findings($this->trip($inside)));
        $this->assertSame([], $this->findings($this->trip($outside)));
    }

    public function test_untracked_document_never_blocks(): void
    {
        $vehicle = Vehicle::factory()->create(['stnk_expires_on' => null, 'contract_to' => null]);

        $this->assertSame([], $this->findings($this->trip($vehicle)));
    }

    public function test_active_block_gives_vehicle_blocked_and_a_block_on_another_date_does_not(): void
    {
        $blocked = Vehicle::factory()->create();
        VehicleBlock::factory()->create(['vehicle_id' => $blocked->id, 'starts_at' => '2026-12-19 00:00:00', 'ends_at' => '2026-12-21 00:00:00']);
        $other = Vehicle::factory()->create();
        VehicleBlock::factory()->create(['vehicle_id' => $other->id, 'starts_at' => '2026-12-01 00:00:00', 'ends_at' => '2026-12-05 00:00:00']);

        $this->assertSame(['VEHICLE_BLOCKED' => 'error'], $this->findings($this->trip($blocked)));
        $this->assertSame([], $this->findings($this->trip($other)));
    }

    public function test_block_on_a_later_day_of_a_multi_day_trip_is_blocked(): void
    {
        // QA review T-066 F1: SYSTEM-FLOW 7.2 "no block on the trip dates", not only the first one.
        $vehicle = Vehicle::factory()->create();
        VehicleBlock::factory()->create(['vehicle_id' => $vehicle->id, 'block_type' => 'downtime', 'starts_at' => '2026-12-21 08:00:00', 'ends_at' => null]);

        $twoDays = $this->trip($vehicle, null, ['planned_return_at' => '2026-12-21 18:00:00']);
        $violations = app(EligibilityRules::class)->check($twoDays);
        $this->assertSame(['VEHICLE_BLOCKED' => 'error'], $this->findings($twoDays));
        $this->assertStringContainsString('sedang rusak', $violations->first()->message);

        $this->assertSame([], $this->findings($this->trip($vehicle)), 'a one-day trip before the block stays eligible');
    }

    public function test_rental_contract_must_have_started_by_the_first_trip_date(): void
    {
        // QA review T-066 F2: SYSTEM-FLOW 7.2 "rental contract covers the dates".
        $late = Vehicle::factory()->create(['ownership' => 'rental', 'contract_from' => '2026-12-21', 'contract_to' => '2027-12-31']);
        $violations = app(EligibilityRules::class)->check($this->trip($late));

        $this->assertSame(['VEHICLE_DOCUMENT_EXPIRED'], $violations->pluck('code')->all());
        $this->assertSame('contract', $violations->first()->context['document']);
        $this->assertSame('CONTRACT_NOT_STARTED', $violations->first()->context['details']['issue']);

        $started = Vehicle::factory()->create(['ownership' => 'rental', 'contract_from' => self::DAY, 'contract_to' => '2027-12-31']);
        $this->assertSame([], $this->findings($this->trip($started)), 'a contract starting on the trip date covers it');
    }

    public function test_retired_vehicle_is_blocked(): void
    {
        $this->assertSame(['VEHICLE_BLOCKED' => 'error'], $this->findings($this->trip(Vehicle::factory()->create(['status' => 'retired']))));
    }

    public function test_driver_on_leave_overlapping_the_trip_is_an_error(): void
    {
        $driver = $this->driver();
        CrewLeave::factory()->create(['crew_member_id' => $driver->id, 'from_date' => '2026-12-18', 'to_date' => self::DAY]);
        $free = $this->driver();
        CrewLeave::factory()->create(['crew_member_id' => $free->id, 'from_date' => '2026-12-10', 'to_date' => '2026-12-19']);

        $this->assertSame(['CREW_ON_LEAVE' => 'error'], $this->findings($this->trip(null, $driver)));
        $this->assertSame([], $this->findings($this->trip(null, $free)));
    }

    public function test_expired_sim_is_an_error_and_expiring_sim_a_warning(): void
    {
        $this->assertSame(['CREW_DOCUMENT_EXPIRED' => 'error'],
            $this->findings($this->trip(null, $this->driver(['license_expires_on' => '2026-12-19']))));
        $this->assertSame(['DOCUMENT_EXPIRING' => 'warning'],
            $this->findings($this->trip(null, $this->driver(['license_expires_on' => '2026-12-31']))));
    }

    public function test_a_driver_without_a_licence_cannot_be_planned(): void
    {
        $violations = app(EligibilityRules::class)->check($this->trip(null, $this->driver(['license_no' => null])));

        $this->assertSame(['CREW_DOCUMENT_EXPIRED'], $violations->pluck('code')->all());
        $this->assertSame('SIM_MISSING', $violations->first()->context['details']['issue']);
    }

    public function test_sim_class_mismatch_is_reported_as_crew_document_expired_with_issue(): void
    {
        $vehicle = Vehicle::factory()->create(['required_license_class' => 'B2']);
        $violations = app(EligibilityRules::class)->check($this->trip($vehicle, $this->driver(['license_class' => 'B1'])));

        $this->assertSame(['CREW_DOCUMENT_EXPIRED'], $violations->pluck('code')->all());
        $this->assertSame('SIM_CLASS_MISMATCH', $violations->first()->context['details']['issue']);
        $this->assertSame([], $this->findings($this->trip($vehicle, $this->driver(['license_class' => 'B2']))));
        $this->assertSame([], $this->findings($this->trip(Vehicle::factory()->create(['required_license_class' => null]), $this->driver(['license_class' => 'C']))));
    }

    public function test_helper_needs_no_sim_but_can_be_on_leave(): void
    {
        $trip = $this->trip();
        $helper = CrewMember::factory()->helper()->create();
        TripCrew::create(['trip_id' => $trip->id, 'crew_member_id' => $helper->id, 'role' => 'helper']);
        CrewLeave::factory()->create(['crew_member_id' => $helper->id, 'from_date' => self::DAY, 'to_date' => self::DAY]);

        $this->assertSame(['CREW_ON_LEAVE' => 'error'], $this->findings($trip->fresh(['vehicle', 'crew.member'])));
    }
}
