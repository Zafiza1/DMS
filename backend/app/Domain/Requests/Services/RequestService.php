<?php

namespace App\Domain\Requests\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Requests\Enums\ApprovalAction;
use App\Domain\Requests\Enums\RequestStatus;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestApproval;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RequestService
{
    /** Columns a transition may set besides status/decision fields; never user-controlled otherwise. */
    private const TRANSITION_ATTRIBUTES = ['priority'];

    /** Generate a human-readable sequential code like DR-000123, race-safe. */
    public function nextCode(string $prefix = 'DR'): string
    {
        return Cache::lock('code-sequence:'.$prefix, 10)->block(5, function () use ($prefix) {
            $row = DB::table('code_sequences')->where('prefix', $prefix)->lockForUpdate()->first();

            if ($row === null) {
                DB::table('code_sequences')->insert(['prefix' => $prefix, 'last_value' => 1]);
                $next = 1;
            } else {
                $next = $row->last_value + 1;
                DB::table('code_sequences')->where('prefix', $prefix)->update(['last_value' => $next]);
            }

            return sprintf('%s-%06d', $prefix, $next);
        });
    }

    /**
     * Allowed status transitions. Anything not listed is rejected.
     *
     * @return array<string, string[]>
     */
    public static function transitions(): array
    {
        return [
            // Submitted → Validated is only reachable through the emergency path (policy-guarded).
            RequestStatus::Submitted->value => [RequestStatus::InReview->value, RequestStatus::Validated->value, RequestStatus::Revision->value, RequestStatus::Rejected->value, RequestStatus::Cancelled->value],
            RequestStatus::InReview->value => [RequestStatus::Validated->value, RequestStatus::Revision->value, RequestStatus::Rejected->value, RequestStatus::Cancelled->value],
            RequestStatus::Validated->value => [RequestStatus::Planned->value, RequestStatus::Cancelled->value],
            RequestStatus::Revision->value => [RequestStatus::Submitted->value, RequestStatus::Cancelled->value],
            RequestStatus::Rejected->value => [RequestStatus::Submitted->value],
            RequestStatus::Planned->value => [RequestStatus::InProgress->value, RequestStatus::Cancelled->value],
            RequestStatus::InProgress->value => [RequestStatus::Reconciliation->value, RequestStatus::Cancelled->value],
            RequestStatus::Reconciliation->value => [RequestStatus::Closed->value],
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes  extra columns set in the same transaction (e.g. operational priority)
     */
    public function transition(DistributionRequest $request, RequestStatus $to, User $actor, ?string $note = null, ?ApprovalAction $action = null, array $attributes = []): DistributionRequest
    {
        $from = $request->status;

        if (! in_array($to->value, self::transitions()[$from->value] ?? [], true)) {
            throw ValidationException::withMessages([
                'status' => "Illegal transition {$from->value} → {$to->value}.",
            ]);
        }

        return DB::transaction(function () use ($request, $to, $actor, $note, $action, $from, $attributes) {
            $attributes = Arr::only($attributes, self::TRANSITION_ATTRIBUTES);
            $request->fill($attributes);
            $request->status = $to;

            if (in_array($to, [RequestStatus::InReview, RequestStatus::Rejected, RequestStatus::Revision], true)) {
                $request->decided_at = now();
                $request->decided_by = $actor->id;
                $request->decision_note = $note;
            }

            if (in_array($to, [RequestStatus::Rejected, RequestStatus::Revision], true)) {
                // A request sent back must be validated again; drop a stale validation.
                $request->validated_at = null;
                $request->validated_by = null;
            }

            if ($to === RequestStatus::Validated) {
                $request->validated_at = now();
                $request->validated_by = $actor->id;
            }

            $request->save();

            if ($action !== null) {
                RequestApproval::create([
                    'distribution_request_id' => $request->id,
                    'approver_user_id' => $actor->id,
                    'action' => $action->value,
                    'note' => $note,
                    'decided_at' => now(),
                ]);
            }

            $auditAction = $action === ApprovalAction::EmergencyApprove ? 'request.emergency_approved' : 'request.'.$to->value;

            AuditLogger::record($auditAction, $request, ['status' => $from->value], ['status' => $to->value] + $attributes);

            return $request->fresh(['items', 'locations', 'approvals.approver', 'requestType', 'requester', 'department', 'validator']);
        });
    }
}
