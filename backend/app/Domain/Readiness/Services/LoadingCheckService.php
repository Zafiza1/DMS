<?php

namespace App\Domain\Readiness\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Planning\Audit\PlanEditorTrail;
use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Enums\TripStatus;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Trip;
use App\Domain\Readiness\Models\TripLoadingCheck;
use App\Models\User;
use App\Support\Errors\ApiProblem;
use App\Support\Language\Language;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Loading check of a trip (CR-10, OQ-9, SOD-05): recorded in the web app by a Supervisor who did not create, edit,
 * submit or approve the plan, nor assign one of its trips (the audit trail prefix `plan.`, PlanEditorTrail). The rule
 * is evaluated here, per user and record, on the locked plan: a Supervisor who also holds another role gets no pass.
 * The audit action `loading_check.recorded` is deliberately outside `plan.*`: recording a check is not editing the
 * plan, so a second Supervisor's check does not make them an editor.
 */
class LoadingCheckService
{
    public function __construct(private readonly TripCargo $cargo) {}

    /** @param array{trip_id: string, result: string, note?: ?string} $data */
    public function record(DistributionPlan $plan, User $actor, array $data): TripLoadingCheck
    {
        return DB::transaction(function () use ($plan, $actor, $data) {
            $locked = DistributionPlan::query()->lockForUpdate()->findOrFail($plan->id);
            $current = $actor->fresh();
            if ($current === null || ! $current->is_active || ! $current->hasPermission('plan:loading-check')) {
                throw ApiProblem::of('FORBIDDEN');
            }
            if (in_array($current->id, [$locked->created_by, $locked->submitted_by, ...PlanEditorTrail::editorIds($locked)], true)) {
                throw ApiProblem::of('SOD_LOADING_CHECK');
            }
            if ($locked->status !== PlanStatus::Active) {
                throw ApiProblem::of('PLAN_STATE_INVALID', ['status' => $locked->status->value]);
            }

            $trip = Trip::query()->where('plan_id', $locked->id)->whereKey($data['trip_id'])->lockForUpdate()->first();
            if ($trip === null) {
                throw ValidationException::withMessages(['trip_id' => Language::pick('Perjalanan ini bukan bagian dari rencana ini.', 'This trip is not part of this plan.')]);
            }
            if (in_array($trip->status, [TripStatus::Cancelled, TripStatus::Closed, TripStatus::Completed, TripStatus::Returned], true) || $trip->actual_depart_at !== null) {
                throw ApiProblem::of('TRIP_STARTED', ['trip' => $trip->code]);
            }
            if (! $this->cargo->requiresLoadingCheck($trip)) {
                throw ValidationException::withMessages(['trip_id' => Language::pick('Perjalanan ini tidak memerlukan pemeriksaan muat.', 'This trip needs no loading check.')]);
            }

            $check = TripLoadingCheck::query()->where('trip_id', $trip->id)->first();
            $before = $check === null ? null : ['result' => $check->result, 'note' => $check->note, 'checked_by' => $check->checked_by];
            $check ??= new TripLoadingCheck(['trip_id' => $trip->id]);
            $check->fill(['result' => $data['result'], 'note' => $data['note'] ?? null]);
            $check->forceFill(['plan_id' => $locked->id, 'checked_by' => $current->id, 'checked_at' => now()])->save();

            AuditLogger::record('loading_check.recorded', $locked, $before, [
                'trip' => $trip->code, 'result' => $check->result, 'note' => $check->note, 'checked_by' => $current->id,
            ], $current->id);

            return $check;
        });
    }
}
