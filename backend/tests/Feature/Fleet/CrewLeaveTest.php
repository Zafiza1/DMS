<?php

namespace Tests\Feature\Fleet;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Fleet\Models\CrewLeave;

/** T-065: leave periods are validated, never overlap, are audited without the reason. */
class CrewLeaveTest extends CrewTestCase
{
    public function test_create_list_and_delete_a_leave_audited_without_reason(): void
    {
        $crew = $this->crew();

        $id = $this->as('supervisor')->postJson("/api/v1/crew/{$crew->id}/leaves", ['from' => '2026-12-20', 'to' => '2026-12-22', 'reason' => 'Rawat inap rahasia'])
            ->assertCreated()->assertJsonPath('data.from', '2026-12-20')->assertJsonPath('data.to', '2026-12-22')->json('data.id');

        $this->as('manager')->getJson("/api/v1/crew/{$crew->id}/leaves")->assertOk()->assertJsonCount(1, 'data')->assertJsonMissingPath('data.0.reason');

        $row = AuditLog::where('action', 'crew.leave_created')->sole();
        $this->assertStringNotContainsString('rahasia', json_encode($row->toArray()));
        $this->assertTrue($row->after['has_reason']);

        $this->as('supervisor')->deleteJson("/api/v1/crew/{$crew->id}/leaves/{$id}")->assertNoContent();
        $this->assertSame(0, CrewLeave::count());
        $this->assertSame(1, AuditLog::where('action', 'crew.leave_deleted')->count());
    }

    public function test_overlapping_leave_is_refused_and_adjacent_is_allowed(): void
    {
        $crew = $this->crew();
        CrewLeave::factory()->create(['crew_member_id' => $crew->id, 'from_date' => '2026-12-20', 'to_date' => '2026-12-22']);

        foreach ([['2026-12-22', '2026-12-24'], ['2026-12-18', '2026-12-20'], ['2026-12-21', '2026-12-21'], ['2026-12-15', '2026-12-30']] as [$from, $to]) {
            $this->as('supervisor')->postJson("/api/v1/crew/{$crew->id}/leaves", ['from' => $from, 'to' => $to])
                ->assertStatus(409)->assertJsonPath('error.code', 'CREW_LEAVE_OVERLAP');
        }
        $this->as('supervisor')->postJson("/api/v1/crew/{$crew->id}/leaves", ['from' => '2026-12-23', 'to' => '2026-12-23'])->assertCreated();

        // Another member may take the same days.
        $this->as('supervisor')->postJson('/api/v1/crew/'.$this->crew(['name' => 'Lain'])->id.'/leaves', ['from' => '2026-12-20', 'to' => '2026-12-22'])->assertCreated();
    }

    public function test_to_before_from_and_bad_dates_are_422(): void
    {
        $crew = $this->crew();

        $this->as('supervisor')->postJson("/api/v1/crew/{$crew->id}/leaves", ['from' => '2026-12-22', 'to' => '2026-12-21'])->assertUnprocessable()->assertJsonValidationErrors(['to']);
        $this->as('supervisor')->postJson("/api/v1/crew/{$crew->id}/leaves", ['from' => 'besok', 'to' => '2026-12-21'])->assertUnprocessable()->assertJsonValidationErrors(['from']);
        $this->as('supervisor')->postJson("/api/v1/crew/{$crew->id}/leaves", ['from' => '2026-12-22', 'to' => '2026-12-22'])->assertCreated();
    }

    public function test_only_fleet_managers_write_and_foreign_leave_is_404(): void
    {
        $crew = $this->crew();
        $other = CrewLeave::factory()->create();

        $this->as('manager')->postJson("/api/v1/crew/{$crew->id}/leaves", ['from' => '2026-12-20', 'to' => '2026-12-22'])->assertForbidden();
        $this->as('distadmin')->deleteJson("/api/v1/crew/{$crew->id}/leaves/{$other->id}")->assertForbidden();
        $this->as('supervisor')->deleteJson("/api/v1/crew/{$crew->id}/leaves/{$other->id}")->assertNotFound();
    }
}
