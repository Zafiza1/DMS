<?php

namespace App\Domain\Field\Reviews\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Field\Models\FieldAssistSession;
use App\Domain\Field\Models\FieldEvent;
use App\Domain\Field\Models\FieldEventReview;
use App\Domain\Planning\Audit\PlanEditorTrail;
use App\Models\User;
use App\Support\Errors\ApiProblem;
use App\Support\Language\Language;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The mutable side of a field event (ADR-0006 D9/D10, SP 4.6 c3): the driver's confirm or dispute and the office decision
 * are writes to `field_event_reviews` (and the assist session) only. The event row is never touched.
 */
class FieldEventReviewService
{
    public const OFFICE_DECISIONS = ['confirm' => 'confirmed', 'dismiss' => 'dismissed', 'escalate' => 'escalated'];

    public function __construct(private readonly FieldReviewNotifier $notifier) {}

    /**
     * Assist uploads recorded for `$user`, oldest first. `status` is derived from the two driver timestamps.
     *
     * @return Collection<int, FieldEventReview>
     */
    public function forDriver(User $user, string $status = 'pending'): Collection
    {
        return FieldEventReview::query()
            ->whereHas('event', fn ($q) => $q->where('user_id', $user->id)->whereNotNull('assist_session_id'))
            ->when($status === 'pending', fn ($q) => $q->whereNull('driver_confirmed_at')->whereNull('driver_disputed_at'))
            ->when($status === 'confirmed', fn ($q) => $q->whereNotNull('driver_confirmed_at'))
            ->when($status === 'disputed', fn ($q) => $q->whereNotNull('driver_disputed_at'))
            ->with(['event.assistSession.supervisor', 'event.trip'])
            ->orderBy('created_at')->orderBy('id')->get();
    }

    /** The person the event was recorded for confirms or disputes it. Idempotent; the other decision on a decided review is 409. */
    public function driverDecide(User $user, string $reviewId, bool $confirm, ?string $reason): FieldEventReview
    {
        return DB::transaction(function () use ($user, $reviewId, $confirm, $reason): FieldEventReview {
            $review = FieldEventReview::query()->lockForUpdate()->whereKey($reviewId)
                ->whereHas('event', fn ($q) => $q->where('user_id', $user->id)->whereNotNull('assist_session_id'))
                ->first() ?? throw ApiProblem::of('NOT_FOUND');
            $review->load(['event.assistSession', 'event.trip']);
            $decided = $review->driver_confirmed_at !== null ? 'confirm' : ($review->driver_disputed_at !== null ? 'dispute' : null);
            if ($decided !== null) {
                if ($decided !== ($confirm ? 'confirm' : 'dispute')) {
                    throw ApiProblem::of('CONFLICT', details: [['field' => 'decision', 'issue' => 'ALREADY_DECIDED', 'message' => Language::pick('Kejadian ini sudah diputuskan: ', 'This event is already decided: ').($decided === 'confirm' ? Language::pick('dikonfirmasi', 'confirmed') : Language::pick('disanggah', 'disputed')).'.']]);
                }

                return $review;
            }
            $event = $review->event;
            $session = $event->assistSession;
            if ($confirm) {
                // The person it was recorded for has seen it: the assist upload needs no further review (an on-behalf event would; those have no login owner).
                $review->forceFill(['driver_confirmed_at' => now(), 'needs_review' => false, 'updated_at' => now()])->save();
                AuditLogger::record('field.event_confirmed', $review, null, ['clientEventId' => $event->client_event_id, 'trip' => $event->trip?->code, 'assistSessionId' => $session?->id], $user->id);
            } else {
                $review->forceFill(['driver_disputed_at' => now(), 'dispute_note' => $reason, 'updated_at' => now()])->save();
                AuditLogger::record('field.event_disputed', $review, null, [
                    'clientEventId' => $event->client_event_id, 'trip' => $event->trip?->code, 'type' => $event->type, 'assistSessionId' => $session?->id, 'reason' => $reason,
                ], $user->id);
                $this->notifier->notifySupervisorsAndManagers('field.event_disputed', [
                    'reviewId' => $review->id, 'tripId' => $event->trip_id, 'trip' => $event->trip?->code, 'clientEventId' => $event->client_event_id,
                    'type' => $event->type, 'driverName' => $user->name, 'reason' => $reason,
                ]);
            }
            $this->syncSession($session);

            return $review;
        });
    }

    /** Session level mirror: disputed as soon as one event is; confirmed only when every event of the session is confirmed. */
    private function syncSession(?FieldAssistSession $session): void
    {
        if ($session === null) {
            return;
        }
        $reviews = FieldEventReview::query()->whereHas('event', fn ($q) => $q->where('assist_session_id', $session->id))->get(['driver_confirmed_at', 'driver_disputed_at']);
        if ($session->driver_disputed_at === null && $session->driver_confirmed_at === null && $reviews->contains(fn ($r) => $r->driver_disputed_at !== null)) {
            $note = FieldEventReview::query()->whereHas('event', fn ($q) => $q->where('assist_session_id', $session->id))->whereNotNull('driver_disputed_at')->orderBy('driver_disputed_at')->orderBy('id')->value('dispute_note');
            $session->forceFill(['driver_disputed_at' => now(), 'dispute_note' => $note])->save();
        } elseif ($session->driver_disputed_at === null && $session->driver_confirmed_at === null && $reviews->isNotEmpty() && $reviews->every(fn ($r) => $r->driver_confirmed_at !== null)) {
            $session->forceFill(['driver_confirmed_at' => now()])->save();
        }
    }

    /**
     * Supervisor or Manager decision on an assisted, on-behalf or disputed event (writes the review row only).
     *
     * @param  'confirm'|'dismiss'|'escalate'  $decision
     */
    public function officeDecide(User $actor, string $tripId, string $clientEventId, string $decision, ?string $note): FieldEventReview
    {
        $outcome = self::OFFICE_DECISIONS[$decision];

        return DB::transaction(function () use ($actor, $tripId, $clientEventId, $decision, $outcome, $note): FieldEventReview {
            $event = FieldEvent::query()->where('trip_id', $tripId)->where('client_event_id', $clientEventId)->orderBy('received_at')->orderBy('id')->first() ?? throw ApiProblem::of('NOT_FOUND');
            $review = FieldEventReview::query()->lockForUpdate()->where('field_event_id', $event->id)->first() ?? throw ApiProblem::of('NOT_FOUND');
            $event->loadMissing(['trip.plan', 'assistSession']);
            $plan = $event->trip?->plan;
            if ($plan !== null && (in_array($actor->id, [$plan->created_by, $plan->submitted_by], true) || PlanEditorTrail::isEditor($plan, $actor->id))) {
                throw ApiProblem::of('SOD_ASSIST_OWN_PLAN'); // SOD-13: the plan builder does not review events of that plan
            }
            if ($event->assistSession?->supervisor_user_id === $actor->id) {
                throw ApiProblem::of('FORBIDDEN'); // the uploader does not review their own upload
            }
            if ($review->review_outcome !== null) {
                if ($review->review_outcome !== $outcome) {
                    throw ApiProblem::of('CONFLICT', details: [['field' => 'decision', 'issue' => 'ALREADY_DECIDED', 'message' => Language::pick('Kejadian ini sudah diputuskan: ', 'This event is already decided: ').Language::term((string) $review->review_outcome).'.']]);
                }

                return $review;
            }
            if ($decision !== 'confirm' && ($note === null || trim($note) === '')) {
                throw ApiProblem::of('NOTE_REQUIRED');
            }
            $review->forceFill(['review_outcome' => $outcome, 'reviewed_by' => $actor->id, 'reviewed_at' => now(), 'needs_review' => false, 'updated_at' => now()])->save();
            AuditLogger::record('field.event_reviewed', $review, null, [
                'decision' => $decision, 'note' => $note, 'clientEventId' => $event->client_event_id, 'trip' => $event->trip?->code,
            ], $actor->id);
            if ($decision === 'escalate') {
                $this->notifier->notifyManagers('field.event_escalated', [
                    'reviewId' => $review->id, 'tripId' => $event->trip_id, 'trip' => $event->trip?->code, 'clientEventId' => $event->client_event_id, 'note' => $note,
                ]);
            }

            return $review;
        });
    }

    /** API shape of a review (API-SPEC 5.10): `kind` assist_upload wins over on_behalf when an event is both; `status` from the driver timestamps. */
    public static function present(FieldEventReview $review, ?FieldEvent $event = null): array
    {
        $event ??= $review->event;
        $status = $review->driver_confirmed_at !== null ? 'confirmed' : ($review->driver_disputed_at !== null ? 'disputed' : 'pending');

        return [
            'reviewId' => $review->id, 'needsReview' => (bool) $review->needs_review, 'kind' => $event->assist_session_id !== null ? 'assist_upload' : 'on_behalf',
            'status' => $status, 'outcome' => $review->review_outcome, 'reviewedBy' => $review->reviewed_by, 'reviewedAt' => $review->reviewed_at?->toIso8601String(),
            'driverConfirmedAt' => $review->driver_confirmed_at?->toIso8601String(), 'driverDisputedAt' => $review->driver_disputed_at?->toIso8601String(),
            'disputeNote' => $review->dispute_note,
        ];
    }
}
