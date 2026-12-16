<?php

namespace App\Domain\Field\Events\Http\Controllers;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Field\Events\Services\FieldEventProcessor;
use App\Domain\Field\Models\FieldEvent;
use App\Domain\Field\Models\FieldEventDiscard;
use App\Domain\Planning\Enums\TripStatus;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;
use App\Http\Controllers\Controller;
use App\Support\Errors\ApiProblem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Laravel\Sanctum\PersonalAccessToken;

/** `/field/events/*` (API-SPEC 5.10, T-074): batch replay, discard notices and the result of one event. */
class FieldEventController extends Controller
{
    private const MAX_BODY_BYTES = 1_048_576;

    private const ISO_WITH_OFFSET = '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(\.\d+)?(Z|[+-]\d{2}:\d{2})$/';

    public function __construct(private readonly FieldEventProcessor $processor) {}

    /** `POST /field/events/batch`: 200 with one result per event, even when events are rejected. */
    public function batch(Request $request): JsonResponse
    {
        if (strlen((string) $request->getContent()) > self::MAX_BODY_BYTES) {
            throw ApiProblem::of('UPLOAD_TOO_LARGE', status: 413);
        }
        $data = $request->validate([
            'sentAt' => ['required', 'string', 'regex:'.self::ISO_WITH_OFFSET],
            'events' => ['required', 'array', 'min:1', 'max:20'],
            'events.*.client_event_id' => ['required', 'uuid'],
            'events.*.trip_id' => ['required', 'uuid'],
            'events.*.plan_version' => ['required', 'integer', 'min:0'],
            'events.*.type' => ['required', 'string', Rule::in(FieldEvent::TYPES)],
            'events.*.client_at' => ['required', 'string', 'regex:'.self::ISO_WITH_OFFSET],
            'events.*.payload' => ['present', 'array'],
            'events.*.on_behalf_of' => ['nullable', 'uuid'],
        ]);

        $token = $request->user()->currentAccessToken();
        $results = $this->processor->processBatch(
            $request->user(), $token instanceof PersonalAccessToken ? $token : null, Carbon::parse($data['sentAt']), array_values($data['events']),
        );

        return response()->json(['results' => $results]);
    }

    /**
     * `POST /field/events/discards`: notice that an event will never be sent. Idempotent by `client_event_id`; the reason is
     * required; an event the server accepted cannot be discarded (409), and a `trip.start` only once the server has
     * refused it (or the trip is cancelled): a start that could still be valid must be sent, not dropped.
     */
    public function discards(Request $request): JsonResponse
    {
        $reasons = array_values(array_diff(FieldEventDiscard::REASONS, ['WIPED_WITH_UNSENT'])); // that one is written by the assist wipe only
        $data = $request->validate([
            'discards' => ['required', 'array', 'min:1', 'max:50'],
            'discards.*.client_event_id' => ['required', 'uuid'],
            'discards.*.type' => ['required', 'string', Rule::in(FieldEvent::TYPES)],
            'discards.*.trip_id' => ['required', 'uuid'],
            'discards.*.client_at' => ['required', 'string', 'regex:'.self::ISO_WITH_OFFSET],
            'discards.*.reason' => ['required', 'string', Rule::in($reasons)],
            'discards.*.reason_text' => ['nullable', 'string', 'max:255', 'required_if:discards.*.reason,LAINNYA'],
            'discards.*.summary' => ['required', 'string', 'max:255'],
        ]);
        $user = $request->user();

        $results = DB::transaction(function () use ($data, $user) {
            $results = [];
            foreach ($data['discards'] as $d) {
                $cid = strtolower($d['client_event_id']);
                $trip = Trip::query()->find(strtolower($d['trip_id']));
                $assigned = $trip !== null && ($trip->driver_id === $user->id
                    || TripCrew::query()->where('trip_id', $trip->id)->whereHas('member', fn ($m) => $m->where('user_id', $user->id))->exists());
                if (! $assigned) {
                    throw ApiProblem::of('TRIP_NOT_FOUND');
                }
                $stored = FieldEvent::query()->where('user_id', $user->id)->where('client_event_id', $cid)->first();
                if ($stored?->status === FieldEvent::STATUS_ACCEPTED) {
                    throw ApiProblem::of('CONFLICT', details: [['field' => 'client_event_id', 'issue' => 'EVENT_ACCEPTED', 'message' => 'Kejadian sudah diterima server dan tidak dapat dibuang.']]);
                }
                if ($d['type'] === 'trip.start' && $stored === null && $trip->actual_depart_at === null && $trip->status !== TripStatus::Cancelled) {
                    throw ApiProblem::of('CONFLICT', details: [['field' => 'type', 'issue' => 'START_STILL_VALID', 'message' => 'Mulai perjalanan masih berlaku dan harus dikirim, bukan dibuang.']]);
                }
                $existing = FieldEventDiscard::query()->where('user_id', $user->id)->where('client_event_id', $cid)->first();
                if ($existing !== null) {
                    $results[] = ['client_event_id' => $cid, 'status' => 'duplicate', 'receivedAt' => $existing->received_at->toIso8601String()];

                    continue;
                }
                $row = new FieldEventDiscard([
                    'client_event_id' => $cid, 'trip_id' => $trip->id, 'event_type' => $d['type'],
                    'client_at' => Carbon::parse($d['client_at'])->setTimezone((string) config('app.timezone')),
                    'reason_code' => $d['reason'], 'reason_text' => $d['reason_text'] ?? null, 'summary' => $d['summary'],
                ]);
                $row->forceFill(['user_id' => $user->id, 'received_at' => now()])->save();
                AuditLogger::record('field.event_discarded', $row, null, [
                    'trip' => $trip->code, 'type' => $d['type'], 'reason' => $d['reason'], 'client_event_id' => $cid,
                ], $user->id);
                $results[] = ['client_event_id' => $cid, 'status' => 'recorded', 'receivedAt' => $row->received_at->toIso8601String()];
            }

            return $results;
        });

        return response()->json(['results' => $results]);
    }

    /** `GET /field/events/{clientEventId}`: the caller's own event (another user's id is 404, SR-43). */
    public function show(Request $request, string $clientEventId): JsonResponse
    {
        $event = FieldEvent::query()->with('review')->where('user_id', $request->user()->id)
            ->where('client_event_id', strtolower($clientEventId))->first() ?? throw ApiProblem::of('NOT_FOUND');
        $review = $event->review;

        return response()->json([
            'clientEventId' => $event->client_event_id, 'status' => $event->status, 'type' => $event->type, 'tripId' => $event->trip_id,
            'code' => $event->code, 'message' => $event->message,
            'clientAt' => $event->client_at->toIso8601String(), 'receivedAt' => $event->received_at->toIso8601String(),
            'onBehalf' => (bool) $event->on_behalf, 'uploadedByAssist' => $event->assist_session_id !== null ? $event->assistSession?->supervisor_user_id : null,
            'lateAfterTokenExpiry' => (bool) $event->late_after_token_expiry,
            'review' => $review === null ? null : [
                'reviewId' => $review->id, 'needsReview' => (bool) $review->needs_review, 'outcome' => $review->review_outcome,
                'reviewedBy' => $review->reviewed_by, 'reviewedAt' => $review->reviewed_at?->toIso8601String(),
                'driverConfirmedAt' => $review->driver_confirmed_at?->toIso8601String(), 'driverDisputedAt' => $review->driver_disputed_at?->toIso8601String(),
                'disputeNote' => $review->dispute_note,
            ],
        ]);
    }
}
