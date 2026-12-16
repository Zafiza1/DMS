<?php

namespace Tests\Feature\Fleet;

use App\Domain\Fleet\Crew\Services\CoCrewView;
use App\Domain\Fleet\Models\AppSetting;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;

/** T-065, PC-04: the other crew of a trip appear by name and role only; the Supervisor contact replaces their phone. */
class CoCrewPhoneTest extends CrewTestCase
{
    public function test_co_crew_has_no_phone_and_supervisor_contact_is_shown(): void
    {
        AppSetting::create(['key' => 'supervisor_contact', 'value' => ['name' => 'Supervisor Gudang', 'phone' => '0811000999']]);
        $trip = Trip::factory()->create();
        $me = $this->crew(['name' => 'Saya']);
        $mate = $this->crew(['name' => 'Rekan', 'role' => 'helper', 'phone' => '0877777777', 'license_no' => null, 'license_class' => null]);
        foreach ([$me, $mate] as $member) {
            TripCrew::create(['trip_id' => $trip->id, 'crew_member_id' => $member->id, 'role' => $member->role]);
        }

        $view = app(CoCrewView::class)->forTrip($trip, $me);

        $this->assertSame([['id' => $mate->id, 'name' => 'Rekan', 'role' => 'helper']], $view['coCrew']);
        $this->assertSame(['name' => 'Supervisor Gudang', 'phone' => '0811000999'], $view['supervisorContact']);
        $this->assertStringNotContainsString('0877777777', json_encode($view));
    }

    public function test_missing_setting_gives_no_contact(): void
    {
        $trip = Trip::factory()->create();
        $me = $this->crew();

        $this->assertNull(app(CoCrewView::class)->forTrip($trip, $me)['supervisorContact']);
    }
}
