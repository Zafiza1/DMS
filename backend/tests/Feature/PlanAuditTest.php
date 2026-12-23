<?php

namespace Tests\Feature;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Planning\Audit\PlanEditorTrail;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripLoadingDocument;
use App\Domain\Requests\Models\RequestItem;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\Support\PlanFixtures;
use Tests\TestCase;

/** T-063, SR-76, ST-65: every plan mutation is audited as `plan.*` in its own transaction; the editor trail matches by prefix. */
class PlanAuditTest extends TestCase
{
    use PlanFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
    }

    /** @return list<string> */
    private function actions(string $planId): array
    {
        return AuditLog::where('entity_id', $planId)->orderBy('created_at')->orderBy('id')->pluck('action')->all();
    }

    /** Plan routes that do not change the plan (or that audit under their own `plan_change.*` family). */
    private const NOT_PLAN_MUTATIONS = [
        'POST api/v1/plans/{plan}/validate', // read-only engine run
        'POST api/v1/plans/{plan}/changes', // raises a plan_change request; the plan changes only when it is approved
        'POST api/v1/plan-changes/{planChange}/reject',
        'POST api/v1/plan-changes/{planChange}/cancel',
        'PUT api/v1/plans/{plan}/loading-check', // T-067: audits `loading_check.recorded` on the trip's check (LoadingCheckSodTest::test_other_supervisor_ok)
        'POST api/v1/trips/{trip}/events/{clientEventId}/review', // T-076: audits `field.event_reviewed` on the review row (EventReviewTest::test_office_decision_writes_the_review_row_only_and_is_one_way)
    ];

    public function test_every_mutating_route_audits(): void
    {
        $sup = $this->seededUser('supervisor@dms.local');
        $mgr = $this->seededUser('manager@dms.local');

        // Each mutating route of plans and trips, driven once, with the audit action it must leave on the plan.
        $plan = $this->draftPlan();
        $id = $plan['id'];
        $this->assertContains('plan.created', $this->actions($id));

        $trip = Trip::where('plan_id', $id)->firstOrFail();
        $this->actingAs($sup)->postJson("/api/v1/trips/{$trip->id}/assign", $this->reviewedToken($id) + ['vehicle_id' => Vehicle::factory()->create(['capacity_weight_kg' => 2000])->id])->assertOk();
        $this->assertContains('plan.trip_assigned', $this->actions($id));

        $this->actingAs($sup)->patchJson("/api/v1/plans/{$id}", $this->updateBody($id))->assertOk();
        $this->assertContains('plan.updated', $this->actions($id));

        // T-068: a cylinder allocation (target form: one cylinder goes back to the unassigned rest) audits as plan.allocated.
        $line = DistributionPlan::with('shipments')->findOrFail($id)->shipments->first()->planned_qty[0];
        RequestItem::whereKey($line['request_item_id'])->update(['uom' => 'tabung']);
        $this->actingAs($sup)->postJson("/api/v1/plans/{$id}/allocations", [
            'expected_updated_at' => DistributionPlan::findOrFail($id)->updated_at->toIso8601String(),
            'request_item_id' => $line['request_item_id'], 'trip_key' => Trip::where('plan_id', $id)->value('code'), 'target_qty' => (int) $line['qty'] - 1,
        ])->assertOk();
        $this->assertContains('plan.allocated', $this->actions($id));
        $this->actingAs($sup)->postJson("/api/v1/plans/{$id}/allocations", [
            'expected_updated_at' => DistributionPlan::findOrFail($id)->updated_at->toIso8601String(),
            'request_item_id' => $line['request_item_id'], 'trip_key' => Trip::where('plan_id', $id)->value('code'), 'target_qty' => (int) $line['qty'],
        ])->assertOk(); // restored, so the plan still validates for submit

        $this->actingAs($sup)->postJson("/api/v1/plans/{$id}/submit")->assertOk();
        $this->assertContains('plan.submitted', $this->actions($id));

        $this->actingAs($mgr)->postJson("/api/v1/plans/{$id}/reject", ['note' => 'Perlu revisi'])->assertOk();
        $this->assertContains('plan.rejected', $this->actions($id));

        $this->actingAs($sup)->postJson("/api/v1/plans/{$id}/submit")->assertOk();
        $this->actingAs($this->extraManager())->postJson("/api/v1/plans/{$id}/approve", $this->reviewedToken($id))->assertOk();
        $this->assertContains('plan.approved', $this->actions($id));

        $trip = Trip::where('plan_id', $id)->firstOrFail();
        $change = $this->actingAs($sup)->postJson("/api/v1/plans/{$id}/changes", [
            'kind' => 'vehicle', 'reason' => 'Truk masuk bengkel', 'base_version' => 1,
            'trips' => [['trip_id' => $trip->id, 'vehicle_id' => Vehicle::factory()->create(['capacity_weight_kg' => 3000])->id]],
        ])->assertCreated()->json('data.id');
        $this->actingAs($mgr)->postJson("/api/v1/plan-changes/{$change}/approve")->assertOk();
        $this->assertContains('plan.changed', $this->actions($id));

        $this->addLiveTrip($id);
        $this->actingAs($mgr)->postJson("/api/v1/trips/{$trip->id}/cancel", ['note' => 'Truk rusak'])->assertOk();
        $this->assertContains('plan.trip_cancelled', $this->actions($id));

        Storage::fake(TripLoadingDocument::DISK);
        $code = DistributionPlan::findOrFail($id)->trips()->firstOrFail()->code;
        $document = $this->actingAs($sup)->postJson("/api/v1/plans/{$id}/trips/{$code}/loading-documents", ['file' => UploadedFile::fake()->create('picking.pdf', 5, 'application/pdf')])
            ->assertCreated()->json('data.id');
        $this->assertContains('plan.loading_document_attached', $this->actions($id));
        $this->deleteJson("/api/v1/plans/{$id}/loading-documents/{$document}")->assertNoContent();
        $this->assertContains('plan.loading_document_removed', $this->actions($id));

        $this->actingAs($mgr)->postJson("/api/v1/plans/{$id}/cancel", ['note' => 'Batal total'])->assertOk();
        $this->assertContains('plan.cancelled', $this->actions($id));

        // Guard: a new mutating route on plans or trips must be added above (or listed as not a plan mutation).
        $covered = [
            'POST api/v1/plans', 'PATCH api/v1/plans/{plan}', 'POST api/v1/plans/{plan}/allocations', 'POST api/v1/plans/{plan}/submit', 'POST api/v1/plans/{plan}/approve',
            'POST api/v1/plans/{plan}/reject', 'POST api/v1/plans/{plan}/cancel', 'POST api/v1/trips/{trip}/assign',
            'POST api/v1/trips/{trip}/cancel', 'POST api/v1/plan-changes/{planChange}/approve',
            'POST api/v1/plans/{plan}/trips/{tripCode}/loading-documents', 'DELETE api/v1/plans/{plan}/loading-documents/{documentId}',
            'POST api/v1/plans/route-matrix', // reads distances, changes nothing
            'PUT api/v1/plans/cost-rates', // audited as trip_costs.updated: LoadingDocumentsAndCostsTest
        ];
        $mutating = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($r) => preg_match('#^api/v1/(plans|trips|plan-changes)#', $r->uri()))
            ->flatMap(fn ($r) => collect($r->methods())->diff(['GET', 'HEAD', 'OPTIONS'])->map(fn ($m) => "{$m} {$r->uri()}"))
            ->values()->all();
        $this->assertSame([], array_values(array_diff($mutating, $covered, self::NOT_PLAN_MUTATIONS)), 'a mutating plan or trip route has no audit test');
    }

    /** @return array<string, mixed> */
    private function updateBody(string $planId): array
    {
        $plan = DistributionPlan::with(['shipments', 'trips.crew', 'trips.stops', 'trips.jobs.shipment'])->findOrFail($planId);
        $shipment = $plan->shipments->first();
        $trip = $plan->trips->first();

        return [
            'expected_updated_at' => $plan->updated_at->toIso8601String(),
            'notes' => 'Catatan baru',
            'shipments' => [['key' => $shipment->code, 'distribution_request_id' => $shipment->distribution_request_id, 'planned_qty' => $shipment->planned_qty]],
            'trips' => [[
                'key' => $trip->code, 'vehicle_id' => $trip->vehicle_id, 'trip_date' => $trip->trip_date->toDateString(), 'shift' => $trip->shift, 'scheduled_depart_at' => $trip->scheduled_depart_at->toDateTimeString(),
                'crew' => $trip->crew->map(fn ($c) => ['crew_member_id' => $c->crew_member_id, 'role' => $c->role->value])->all(),
                'shipment_keys' => [$shipment->code], 'stops' => [['role' => 'depot', 'label' => 'Gudang']],
            ]],
        ];
    }

    public function test_audit_failure_rolls_back(): void
    {
        $sup = $this->seededUser('supervisor@dms.local');
        $plan = $this->draftPlan();
        $id = $plan['id'];
        $trip = Trip::where('plan_id', $id)->firstOrFail();
        $before = DistributionPlan::findOrFail($id);

        AuditLog::creating(fn (AuditLog $log) => str_starts_with($log->action, 'plan.') ? throw new \RuntimeException('audit store down') : null);
        $this->withoutExceptionHandling();

        foreach ([
            fn () => $this->actingAs($sup)->postJson("/api/v1/plans/{$id}/submit"),
            fn () => $this->actingAs($sup)->postJson("/api/v1/trips/{$trip->id}/cancel", ['note' => 'Truk rusak']),
            fn () => $this->actingAs($sup)->postJson("/api/v1/trips/{$trip->id}/assign", $this->reviewedToken($id) + ['shift' => 'malam']),
            fn () => $this->actingAs($sup)->postJson("/api/v1/plans/{$id}/cancel", ['note' => 'Batal total']),
        ] as $call) {
            try {
                $call();
                $this->fail('the mutation must fail when its audit row cannot be written');
            } catch (\RuntimeException $e) {
                $this->assertSame('audit store down', $e->getMessage());
            }
        }

        $fresh = DistributionPlan::findOrFail($id);
        $this->assertSame('draft', $fresh->status->value);
        $this->assertEquals($before->updated_at, $fresh->updated_at);
        $this->assertSame('draft', $trip->fresh()->status->value);
        $this->assertSame('pagi', $trip->fresh()->shift);
        $this->assertSame(['plan.created'], $this->actions($id));
    }

    public function test_new_plan_action_counts_as_editor(): void
    {
        $plan = $this->submittedPlan();
        $id = $plan['id'];
        $mgr = $this->seededUser('manager@dms.local');

        // An action that does not exist today: it counts because it starts with `plan.`.
        $this->actingAs($mgr);
        AuditLogger::record('plan.annotated_by_future_feature', DistributionPlan::findOrFail($id), null, ['x' => 1]);
        $this->assertTrue(PlanEditorTrail::isEditor(DistributionPlan::findOrFail($id), $mgr->id));

        $this->actingAs($mgr)->postJson("/api/v1/plans/{$id}/approve", $this->reviewedToken($id))->assertForbidden()->assertJsonPath('error.code', 'SOD_OWN_PLAN');
        $this->actingAs($this->extraManager())->postJson("/api/v1/plans/{$id}/approve", $this->reviewedToken($id))->assertOk();
    }

    public function test_loading_check_not_editor(): void
    {
        $plan = $this->submittedPlan();
        $id = $plan['id'];
        $mgr = $this->seededUser('manager@dms.local');

        $this->actingAs($mgr);
        AuditLogger::record('loading_check.recorded', DistributionPlan::findOrFail($id), null, ['ok' => true]);
        AuditLogger::record('trip.dispatch_checked', DistributionPlan::findOrFail($id), null, ['ok' => true]);
        AuditLogger::record('plan_change.requested', DistributionPlan::findOrFail($id), null, ['ok' => true]);
        $this->assertFalse(PlanEditorTrail::isEditor(DistributionPlan::findOrFail($id), $mgr->id));

        $this->actingAs($mgr)->postJson("/api/v1/plans/{$id}/approve", $this->reviewedToken($id))->assertOk()->assertJsonPath('data.status', 'active');
    }
}
