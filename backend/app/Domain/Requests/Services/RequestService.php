<?php

namespace App\Domain\Requests\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Requests\Enums\ApprovalAction;
use App\Domain\Requests\Enums\RequestStatus;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestApproval;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RequestService
{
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

    public function transition(DistributionRequest $request, RequestStatus $to, User $actor, ?string $note = null, ?ApprovalAction $action = null): DistributionRequest
    {
        $from = $request->status;

        if (! in_array($to->value, self::transitions()[$from->value] ?? [], true)) {
            throw ValidationException::withMessages([
                'status' => "Illegal transition {$from->value} → {$to->value}.",
            ]);
        }

        return DB::transaction(function () use ($request, $to, $actor, $note, $action, $from) {
            $request->status = $to;

            if (in_array($to, [RequestStatus::Validated, RequestStatus::Rejected, RequestStatus::Revision], true)) {
                $request->decided_at = now();
                $request->decided_by = $actor->id;
                $request->decision_note = $note;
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

            AuditLogger::record('request.'.$to->value, $request, ['status' => $from->value], ['status' => $to->value]);

            return $request->fresh(['items', 'locations', 'approvals.approver', 'requestType', 'requester', 'department']);
        });
    }
}
