<?php

namespace App\Domain\Requests\Services;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Notifications\Services\WorkflowNotifier;
use App\Domain\Requests\Enums\ApprovalAction;
use App\Domain\Requests\Enums\RequestStatus;
use App\Domain\Requests\Exceptions\RequestProblem;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestApproval;
use App\Domain\Shared\Services\CodeSequence;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class RequestService
{
    /** Columns a transition may set besides status/decision fields; never user-controlled otherwise. */
    private const TRANSITION_ATTRIBUTES = ['priority', 'urgent_reason', 'submitted_by', 'submitted_at'];

    public function __construct(private readonly CodeSequence $codes, private readonly WorkflowNotifier $notifier) {}

    /** Generate a human-readable sequential code like DR-000123, race-safe. */
    public function nextCode(string $prefix = 'DR'): string
    {
        return $this->codes->next($prefix);
    }

    /**
     * Allowed status transitions. Anything not listed is rejected with 409 `REQUEST_STATE_INVALID`.
     * No department approval step exists any more (CR-0001): Admin Distribusi submits straight to `in_review`,
     * or to `validated` when the submitter needs no approval (`approveOnSubmit`).
     *
     * @return array<string, string[]>
     */
    public static function transitions(): array
    {
        return [
            RequestStatus::Draft->value => [RequestStatus::InReview->value, RequestStatus::Validated->value, RequestStatus::Cancelled->value],
            RequestStatus::InReview->value => [RequestStatus::Validated->value, RequestStatus::Revision->value, RequestStatus::Rejected->value, RequestStatus::Cancelled->value],
            RequestStatus::Revision->value => [RequestStatus::InReview->value, RequestStatus::Validated->value, RequestStatus::Cancelled->value],
            RequestStatus::Rejected->value => [RequestStatus::InReview->value, RequestStatus::Validated->value],
            RequestStatus::Validated->value => [RequestStatus::Planned->value, RequestStatus::Cancelled->value],
            // Planned → Validated when its plan is cancelled, so the request can be planned again (T-027).
            RequestStatus::Planned->value => [RequestStatus::InProgress->value, RequestStatus::Validated->value],
            RequestStatus::InProgress->value => [RequestStatus::Reconciliation->value, RequestStatus::Cancelled->value],
            RequestStatus::Reconciliation->value => [RequestStatus::Closed->value],
        ];
    }

    /**
     * Callers changing a request that other actors may touch concurrently (e.g. PlanLifecycle) must hold
     * a lockForUpdate on it inside their transaction; this method does not lock.
     *
     * @param  array<string, mixed>  $attributes  extra columns set in the same transaction (see TRANSITION_ATTRIBUTES)
     */
    public function transition(DistributionRequest $request, RequestStatus $to, User $actor, ?string $note = null, ?ApprovalAction $action = null, array $attributes = []): DistributionRequest
    {
        $from = $request->status;

        if (! in_array($to->value, self::transitions()[$from->value] ?? [], true)) {
            throw RequestProblem::stateInvalid($from);
        }

        return DB::transaction(function () use ($request, $to, $actor, $note, $action, $from, $attributes) {
            $attributes = Arr::only($attributes, self::TRANSITION_ATTRIBUTES);
            $request->fill($attributes);
            $request->status = $to;

            if (in_array($to, [RequestStatus::Rejected, RequestStatus::Revision, RequestStatus::Cancelled], true)) {
                $request->decided_at = now();
                $request->decided_by = $actor->id;
                $request->decision_note = $note;
            }

            if ($to === RequestStatus::InReview || ($to === RequestStatus::Validated && $from->isEditable())) {
                // A (re)submission starts a fresh review: the previous return or reject note stays in `request_approvals`.
                $request->decided_at = null;
                $request->decided_by = null;
                $request->decision_note = null;
            }

            if (in_array($to, [RequestStatus::Rejected, RequestStatus::Revision], true)) {
                // A request sent back must be validated again; drop a stale validation.
                $request->validated_at = null;
                $request->validated_by = null;
            }

            // Returning from a cancelled plan keeps the original Distribution validation record.
            if ($to === RequestStatus::Validated && $from !== RequestStatus::Planned) {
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

            $auditAction = $to === RequestStatus::InReview ? 'request.submitted' : 'request.'.$to->value;

            AuditLogger::record($auditAction, $request, ['status' => $from->value], ['status' => $to->value] + $attributes);

            $this->notifier->requestMoved($request, $from, $to, $actor);

            return $request->fresh(['items', 'locations', 'approvals.approver', 'requestType', 'requester', 'department', 'validator', 'enteredBy', 'openWarnings']);
        });
    }

    /**
     * Distribution validation, return or reject (API-SPEC 5.1, FR-007). Only `in_review`; the caller must not have
     * entered, completed or submitted the request (SOD-01, SOD-02).
     *
     * @param  array{decision: string, priority?: ?string, urgent_reason?: ?string, note?: ?string}  $data
     */
    public function decide(DistributionRequest $request, User $actor, array $data): DistributionRequest
    {
        return DB::transaction(function () use ($request, $actor, $data) {
            $locked = DistributionRequest::query()->lockForUpdate()->findOrFail($request->id);
            if ($locked->status !== RequestStatus::InReview) {
                throw RequestProblem::stateInvalid($locked->status);
            }
            $this->assertSeparationOfDuties($locked, $actor);

            [$target, $action, $attributes] = match ($data['decision']) {
                'validate' => $this->validationOutcome($locked, $data),
                'reject' => [RequestStatus::Rejected, ApprovalAction::Reject, []],
                'revision' => [RequestStatus::Revision, ApprovalAction::Revision, []],
            };

            return $this->transition($locked, $target, $actor, $data['note'] ?? null, $action, $attributes);
        });
    }

    /**
     * A submitter without `request:needs-approval` skips the review: the request is validated at once, under the same
     * cargo gate as a Supervisor's validation, and the approval history says that nobody else reviewed it.
     * The caller holds the row lock.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function approveOnSubmit(DistributionRequest $locked, User $actor, array $attributes): DistributionRequest
    {
        $this->applyCargoCorrection($locked, []);

        return $this->transition($locked, RequestStatus::Validated, $actor, 'Otomatis: pengaju tidak membutuhkan approval.', ApprovalAction::Validate, $attributes);
    }

    /** @return array{0: RequestStatus, 1: ApprovalAction, 2: array<string, mixed>} */
    private function validationOutcome(DistributionRequest $request, array $data): array
    {
        $this->applyCargoCorrection($request, $data);
        $priority = (string) $data['priority'];
        $attributes = ['priority' => $priority];
        if ($priority === 'urgent') {
            // The operational priority `urgent` needs a reason here too (API-SPEC 5.1); the Admin's own reason may stand.
            $attributes['urgent_reason'] = UrgentReason::resolve($priority, $data['urgent_reason'] ?? $request->urgent_reason);
        }

        return [RequestStatus::Validated, ApprovalAction::Validate, $attributes];
    }

    /**
     * All three cargo dimensions must be > 0 to validate (CR-0002). The Supervisor may correct them in the same call:
     * each changed value is audited with before and after, in the caller's transaction, before the check runs.
     *
     * @param  array<string, mixed>  $data
     */
    private function applyCargoCorrection(DistributionRequest $request, array $data): void
    {
        $columns = ['cargo_weight_kg', 'cargo_volume_m3', 'cargo_area_m2'];
        $before = [];
        $after = [];
        foreach ($columns as $column) {
            if (array_key_exists($column, $data) && (float) ($data[$column] ?? 0) !== (float) ($request->{$column} ?? 0)) {
                $before[$column] = $request->{$column};
                $after[$column] = $data[$column];
            }
        }
        if ($after !== []) {
            $request->update($after);
            AuditLogger::record('request.cargo_corrected', $request, $before, $after);
        }

        $missing = array_values(array_filter($columns, fn (string $c) => $request->{$c} === null || (float) $request->{$c} <= 0));
        if ($missing !== []) {
            throw RequestProblem::cargoDimensionsRequired($missing);
        }
    }

    /**
     * SOD-01 / SOD-02, NULL-safe and over the whole history: the columns hold only the last actor, so the append-only
     * audit trail is read too. Anyone who ever created, edited, attached evidence to or submitted the request (across
     * revision cycles) is refused (T-056 QA F1, F5).
     */
    public function assertSeparationOfDuties(DistributionRequest $request, User $actor): void
    {
        match ($this->separationOfDutiesBlock($request, $actor)) {
            'SOD_OWN_ENTRY' => throw RequestProblem::ownEntry(),
            'SOD_OWN_COMPLETION' => throw RequestProblem::ownCompletion(),
            default => null,
        };
    }

    /**
     * The SOD code that would refuse `$actor` deciding this request (`SOD_OWN_ENTRY`, `SOD_OWN_COMPLETION`), or null.
     * The detail page uses it to explain instead of offering a decision the server will refuse.
     */
    public function separationOfDutiesBlock(DistributionRequest $request, User $actor): ?string
    {
        // Same exemption as on submit: a Super Admin, or a user whose `request:needs-approval` is cleared.
        if (! $actor->needsRequestApproval()) {
            return null;
        }

        $audited = AuditLog::query()
            ->where('entity_type', $request->getMorphClass())
            ->where('entity_id', $request->getKey())
            ->where('actor_user_id', $actor->id)
            ->whereIn('action', ['request.created', 'request.updated', 'request.attachment_added', 'request.submitted'])
            ->pluck('action');

        if (($request->entered_by !== null && $request->entered_by === $actor->id) || $audited->contains('request.created')) {
            return 'SOD_OWN_ENTRY';
        }
        $participant = $audited->isNotEmpty();
        foreach ([$request->completed_by, $request->submitted_by] as $column) {
            $participant = $participant || ($column !== null && $column === $actor->id);
        }

        return $participant ? 'SOD_OWN_COMPLETION' : null;
    }

    /** Cancel with a reason (API-SPEC 5.1): not for `planned` and later, cancel the plan first. */
    public function cancel(DistributionRequest $request, User $actor, string $note): DistributionRequest
    {
        return DB::transaction(function () use ($request, $actor, $note) {
            $locked = DistributionRequest::query()->lockForUpdate()->findOrFail($request->id);
            if (! $locked->status->isCancellable()) {
                throw RequestProblem::stateInvalid($locked->status);
            }

            return $this->transition($locked, RequestStatus::Cancelled, $actor, $note);
        });
    }
}
