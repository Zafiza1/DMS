<?php

namespace Tests\Feature\Fleet;

use App\Domain\Fleet\Models\CrewLeave;

/** T-066: `GET /crew?readiness=` left to this task by T-065. */
class CrewReadinessFilterTest extends CrewTestCase
{
    public function test_readiness_filter_splits_ready_from_not_ready(): void
    {
        $ready = $this->crew(['name' => 'Ready Driver']);
        $leave = $this->crew(['name' => 'Leave Driver']);
        CrewLeave::factory()->create(['crew_member_id' => $leave->id, 'from_date' => now()->subDay()->toDateString(), 'to_date' => now()->addDay()->toDateString()]);
        $future = $this->crew(['name' => 'Future Leave']);
        CrewLeave::factory()->create(['crew_member_id' => $future->id, 'from_date' => now()->addDays(5)->toDateString(), 'to_date' => now()->addDays(6)->toDateString()]);
        $expired = $this->crew(['name' => 'Expired Driver', 'license_expires_on' => now()->subDay()->toDateString()]);
        $inactive = $this->crew(['name' => 'Inactive Driver', 'is_active' => false]);
        $helper = $this->crew(['name' => 'Helper', 'role' => 'helper', 'license_expires_on' => now()->subYear()->toDateString()]);

        $names = fn (string $r) => collect($this->as('supervisor')->getJson("/api/v1/crew?readiness={$r}")->assertOk()->json('data'))->pluck('name')->sort()->values()->all();

        $this->assertSame(['Future Leave', 'Helper', 'Ready Driver'], $names('ready'));
        $this->assertSame(['Expired Driver', 'Inactive Driver', 'Leave Driver'], $names('not_ready'));
        $this->as('supervisor')->getJson('/api/v1/crew?readiness=maybe')->assertUnprocessable();
    }
}
