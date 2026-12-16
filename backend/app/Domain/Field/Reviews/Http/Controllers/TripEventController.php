<?php

namespace App\Domain\Field\Reviews\Http\Controllers;

use App\Domain\Field\Models\FieldEvent;
use App\Domain\Field\Models\FieldEventDiscard;
use App\Domain\Field\Models\FieldEventReview;
use App\Domain\Field\Reviews\Services\FieldEventReviewService;
use App\Domain\Planning\Models\Trip;
use App\Support\Errors\ApiProblem;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;

/** Office side (R-3, `trip:events`): the Supervisor review read of a trip's field events and the review decision. */
class TripEventController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly FieldEventReviewService $reviews) {}

    /** GET /trips/{trip}/events: accepted and rejected events with their codes and flags, plus discard notices (UF-11). */
    public function index(Request $request, string $trip): JsonResponse
    {
        $this->authorize('viewAny', FieldEventReview::class);
        $row = Trip::query()->find($trip) ?? throw ApiProblem::of('NOT_FOUND');

        $events = FieldEvent::query()->where('trip_id', $row->id)->with(['review', 'assistSession', 'user:id,name'])
            ->orderBy('received_at')->orderBy('id')->get();
        $discards = FieldEventDiscard::query()->where('trip_id', $row->id)->with(['assistSession', 'user:id,name'])
            ->orderBy('received_at')->orderBy('id')->get();

        return response()->json([
            'tripId' => $row->id,
            'events' => $events->map(fn (FieldEvent $e) => [
                'clientEventId' => $e->client_event_id, 'status' => $e->status, 'type' => $e->type, 'code' => $e->code, 'message' => $e->message,
                'userId' => $e->user_id, 'userName' => $e->user?->name, 'stopId' => $e->stop_id, 'payload' => $e->payload,
                'clientAt' => $e->client_at->toIso8601String(), 'receivedAt' => $e->received_at->toIso8601String(), 'clockSkewMs' => $e->clock_skew_ms,
                'onBehalf' => (bool) $e->on_behalf, 'onBehalfOf' => $e->on_behalf_of, 'uploadedByAssist' => $e->assistSession?->supervisor_user_id,
                'lateAfterTokenExpiry' => (bool) $e->late_after_token_expiry,
                'review' => $e->review === null ? null : FieldEventReviewService::present($e->review, $e),
            ])->values()->all(),
            'discards' => $discards->map(fn (FieldEventDiscard $d) => [
                'clientEventId' => $d->client_event_id, 'type' => $d->event_type, 'userId' => $d->user_id, 'userName' => $d->user?->name,
                'clientAt' => $d->client_at->toIso8601String(), 'receivedAt' => $d->received_at->toIso8601String(),
                'reason' => $d->reason_code, 'reasonText' => $d->reason_text, 'summary' => $d->summary, 'uploadedByAssist' => $d->assistSession?->supervisor_user_id,
            ])->values()->all(),
        ]);
    }

    /** POST /trips/{trip}/events/{clientEventId}/review {decision: confirm|dismiss|escalate, note} */
    public function review(Request $request, string $trip, string $clientEventId): JsonResponse
    {
        $this->authorize('viewAny', FieldEventReview::class);
        $known = FieldEventReview::query()->whereHas('event', fn ($q) => $q->where('trip_id', strtolower($trip))->where('client_event_id', strtolower($clientEventId)))->exists();
        if (! $known) {
            throw ApiProblem::of('NOT_FOUND');
        }
        $this->authorize('decide', FieldEventReview::class); // after the lookup: Super Admin may read but not decide
        $data = $request->validate([
            'decision' => ['required', 'string', Rule::in(array_keys(FieldEventReviewService::OFFICE_DECISIONS))],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $review = $this->reviews->officeDecide($request->user(), strtolower($trip), strtolower($clientEventId), $data['decision'], $data['note'] ?? null);

        return response()->json(['review' => FieldEventReviewService::present($review->load('event'))]);
    }
}
