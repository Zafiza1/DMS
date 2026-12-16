<?php

namespace App\Domain\Field\Reviews\Http\Controllers;

use App\Domain\Field\Reviews\Services\FieldEventReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;

/** Driver side (PC-10): the person an assist upload was recorded for sees it at the next login and confirms or disputes it. */
class FieldEventReviewController extends Controller
{
    public function __construct(private readonly FieldEventReviewService $reviews) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['status' => ['nullable', 'string', Rule::in(['pending', 'confirmed', 'disputed'])]]);
        $status = $data['status'] ?? 'pending';
        $rows = $this->reviews->forDriver($request->user(), $status);

        return response()->json(['reviews' => $rows->map(function ($review) {
            $event = $review->event;
            $supervisor = $event->assistSession?->supervisor;

            return [
                'reviewId' => $review->id, 'clientEventId' => $event->client_event_id, 'tripId' => $event->trip_id, 'type' => $event->type,
                'clientAt' => $event->client_at->toIso8601String(), 'summary' => $event->type.' - '.($event->trip?->code ?? '-'),
                'kind' => 'assist_upload', 'status' => FieldEventReviewService::present($review, $event)['status'],
                'uploadedByAssist' => $event->assistSession?->supervisor_user_id, 'uploadedByAssistName' => $supervisor?->name,
                'eventStatus' => $event->status, 'code' => $event->code,
            ];
        })->values()->all(), 'serverTime' => now()->toIso8601String()]);
    }

    public function confirm(Request $request, string $review): JsonResponse
    {
        return $this->respond($this->reviews->driverDecide($request->user(), strtolower($review), true, null));
    }

    public function dispute(Request $request, string $review): JsonResponse
    {
        $request->merge(['reason' => trim((string) $request->input('reason'))]);
        $data = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:255']]);

        return $this->respond($this->reviews->driverDecide($request->user(), strtolower($review), false, $data['reason']));
    }

    private function respond($review): JsonResponse
    {
        return response()->json(['review' => FieldEventReviewService::present($review)]);
    }
}
