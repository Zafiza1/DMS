<?php

namespace App\Domain\Readiness\Http\Controllers;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\VehicleBlock;
use App\Domain\Planning\Models\Trip;
use App\Domain\Readiness\Models\ChecklistItem;
use App\Domain\Readiness\Models\ChecklistItemChange;
use App\Domain\Readiness\Models\TripCheckIn;
use App\Domain\Readiness\Models\TripChecklist;
use App\Domain\Readiness\Models\TripLoadingCheck;
use App\Domain\Readiness\Services\CheckInService;
use App\Domain\Readiness\Services\ChecklistTemplateService;
use App\Domain\Readiness\Services\StartGate;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;

/**
 * Day-of readiness for the web app (API-SPEC 5.2 readiness rows). Driver and helper entry points (checklist submit,
 * own check-in) are field routes served through the event pipeline of T-073/T-074 on the same services.
 */
class ReadinessController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly StartGate $gate,
        private readonly ChecklistTemplateService $template,
        private readonly CheckInService $checkIns,
    ) {}

    public function show(Trip $trip): JsonResponse
    {
        $this->authorize('viewReadiness', TripChecklist::class);

        return response()->json(['data' => $this->picture($trip)]);
    }

    public function template(): JsonResponse
    {
        $this->authorize('viewReadiness', ChecklistItem::class);

        return response()->json(['data' => [
            'items' => $this->template->items()->map(fn (ChecklistItem $i) => $this->item($i))->all(),
            'pendingChanges' => $this->template->pendingChanges()->map(fn (ChecklistItemChange $c) => $this->change($c))->all(),
        ]]);
    }

    public function updateTemplate(Request $request): JsonResponse
    {
        $this->authorize('editTemplate', ChecklistItem::class);
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.key' => ['required', 'string', 'regex:/^[a-z][a-z0-9_]{1,39}$/', 'distinct'],
            'items.*.label' => ['sometimes', 'string', 'min:2', 'max:160'],
            'items.*.sort_order' => ['sometimes', 'integer', 'between:0,32000'],
            'items.*.is_active' => ['sometimes', 'boolean'],
            'items.*.critical' => ['sometimes', 'boolean'],
        ]);

        $pending = $this->template->edit($request->user(), $data['items']);
        $body = ['data' => [
            'items' => $this->template->items()->map(fn (ChecklistItem $i) => $this->item($i))->all(),
            'changes' => array_map(fn (ChecklistItemChange $c) => $this->change($c), $pending),
        ]];
        if ($pending === []) {
            return response()->json($body);
        }

        return response()->json($body + ['changeId' => $pending[0]->id, 'status' => 'pending_manager_confirmation'], 202);
    }

    public function confirmChange(Request $request, ChecklistItemChange $templateChange): JsonResponse
    {
        $this->authorize('confirmTemplate', ChecklistItem::class);
        $confirmed = $this->template->confirm($templateChange, $request->user());

        return response()->json(['data' => $this->change($confirmed)]);
    }

    public function checkIn(Request $request, Trip $trip): JsonResponse
    {
        $this->authorize('recordOnBehalf', TripCheckIn::class);
        $data = $request->validate(['crew_member_id' => ['required', 'uuid', Rule::exists('crew_members', 'id')]]);
        $member = CrewMember::query()->findOrFail($data['crew_member_id']);

        $result = $this->checkIns->checkIn($trip, $member, $request->user());

        return response()->json(['data' => $this->checkInRow($result['checkIn'], $member)], $result['created'] ? 201 : 200);
    }

    /** @return array<string, mixed> */
    private function picture(Trip $trip): array
    {
        $trip->loadMissing(['vehicle', 'crew.member']);
        $result = $this->gate->evaluate($trip);
        $checklist = $trip->vehicle_id === null ? null
            : TripChecklist::query()->with('results')->where('trip_id', $trip->id)->where('vehicle_id', $trip->vehicle_id)->first();
        $checkIns = TripCheckIn::query()->where('trip_id', $trip->id)->get()->keyBy('crew_member_id');
        $loading = TripLoadingCheck::query()->where('trip_id', $trip->id)->first();

        return [
            'tripId' => $trip->id,
            'tripCode' => $trip->code,
            'startable' => $result->startable(),
            'reasons' => $result->reasons,
            'warnings' => $result->warnings,
            'checklist' => $checklist === null ? null : [
                'id' => $checklist->id,
                'submittedBy' => $checklist->submitted_by,
                'receivedAt' => $checklist->received_at->toIso8601String(),
                'hasFailedCritical' => $checklist->has_failed_critical,
                'hasFailedNoncritical' => $checklist->has_failed_noncritical,
                'results' => $checklist->results->sortBy('item_key')->values()->map(fn ($r) => [
                    'key' => $r->item_key, 'label' => $r->label, 'critical' => $r->critical, 'ok' => $r->ok, 'note' => $r->note,
                ])->all(),
            ],
            // Name and role only: no phone, KTP or SIM in any readiness answer (ST-80).
            'checkIns' => $trip->crew->map(fn ($c) => [
                'crewMemberId' => $c->crew_member_id, 'name' => $c->member?->name, 'role' => $c->role->value,
                'checkedIn' => $checkIns->has($c->crew_member_id),
                'onBehalf' => $checkIns->get($c->crew_member_id)?->on_behalf,
                'receivedAt' => $checkIns->get($c->crew_member_id)?->received_at?->toIso8601String(),
            ])->values()->all(),
            'loadingCheckRequired' => $result->loadingCheckRequired,
            'loadingCheck' => $loading === null ? null : [
                'result' => $loading->result, 'note' => $loading->note, 'checkedBy' => $loading->checked_by, 'checkedAt' => $loading->checked_at->toIso8601String(),
            ],
            'blocks' => $trip->vehicle_id === null ? [] : VehicleBlock::query()->where('vehicle_id', $trip->vehicle_id)->active()->orderBy('starts_at')->get()
                ->map(fn (VehicleBlock $b) => ['id' => $b->id, 'type' => $b->block_type->value, 'from' => $b->starts_at?->toIso8601String(), 'to' => $b->ends_at?->toIso8601String(), 'reason' => $b->reason])->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function item(ChecklistItem $item): array
    {
        return ['key' => $item->item_key, 'label' => $item->label, 'critical' => $item->critical, 'sortOrder' => $item->sort_order, 'isActive' => $item->is_active];
    }

    /** @return array<string, mixed> */
    private function change(ChecklistItemChange $change): array
    {
        return [
            'changeId' => $change->id, 'kind' => $change->kind, 'status' => $change->status, 'proposed' => $change->proposed,
            'requestedBy' => $change->requested_by, 'requestedAt' => $change->requested_at?->toIso8601String(),
            'decidedBy' => $change->decided_by, 'decidedAt' => $change->decided_at?->toIso8601String(),
        ];
    }

    /** @return array<string, mixed> */
    private function checkInRow(TripCheckIn $checkIn, CrewMember $member): array
    {
        return [
            'crewMemberId' => $member->id, 'name' => $member->name, 'onBehalf' => $checkIn->on_behalf,
            'receivedAt' => $checkIn->received_at->toIso8601String(),
        ];
    }
}
