<?php

namespace App\Domain\Planning\Http\Controllers;

use App\Domain\Fleet\Enums\CrewRole;
use App\Domain\Planning\Enums\ShipmentStatus;
use App\Domain\Planning\Enums\TripStatus;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;
use App\Domain\Planning\Models\TripJob;
use App\Domain\Planning\Models\TripStop;
use App\Domain\Planning\Services\WorkOrderService;
use App\Domain\Readiness\Services\StartGate;
use App\Http\Controllers\Controller;
use App\Support\Language\Language;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Work orders (SPK): one per trip of an approved plan. */
class WorkOrderController extends Controller
{
    public function __construct(private readonly WorkOrderService $orders, private readonly StartGate $gate) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermission('trip:view'), 403);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:60'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'crew' => ['nullable', Rule::in(['missing', 'chosen'])],
            'open' => ['nullable', 'boolean'], // trips still to depart, the next one first, with what blocks each
        ]);

        $open = $request->boolean('open');

        $page = Trip::query()->with(['plan:id,code,status', 'vehicle:id,plate_no,type', 'crew.member:id,name', 'stops'])->whereNotNull('spk_no')
            ->when($filters['from'] ?? null, fn ($q, $day) => $q->whereDate('trip_date', '>=', $day))
            ->when($filters['to'] ?? null, fn ($q, $day) => $q->whereDate('trip_date', '<=', $day))
            ->when(($filters['crew'] ?? null) === 'missing', fn ($q) => $q->whereDoesntHave('crew')->where('status', '!=', TripStatus::Cancelled))
            ->when(($filters['crew'] ?? null) === 'chosen', fn ($q) => $q->whereHas('crew'))
            ->when(filled($filters['q'] ?? null), function ($q) use ($filters) {
                $needle = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($filters['q'])).'%';
                $q->where(fn ($w) => $w->whereRaw("LOWER(spk_no) LIKE ? ESCAPE '!'", [$needle])
                    ->orWhereRaw("LOWER(code) LIKE ? ESCAPE '!'", [$needle])
                    ->orWhereHas('vehicle', fn ($v) => $v->whereRaw("LOWER(plate_no) LIKE ? ESCAPE '!'", [$needle])));
            })
            ->when($open, fn ($q) => $q->whereIn('status', [TripStatus::Planned, TripStatus::Assigned, TripStatus::Ready])->orderBy('trip_date')->orderBy('spk_no'), fn ($q) => $q->orderByDesc('spk_no'))
            ->cursorPaginate($open ? 25 : 50);

        return response()->json([
            'data' => collect($page->items())->map(fn (Trip $trip) => $this->head($trip) + ($open ? ['blockers' => $this->gate->evaluate($trip)->reasons] : []))->all(),
            'meta' => ['next_cursor' => $page->nextCursor()?->encode(), 'prev_cursor' => $page->previousCursor()?->encode()],
        ]);
    }

    public function show(Request $request, Trip $trip): JsonResponse
    {
        abort_unless($request->user()->hasPermission('trip:view'), 403);

        return $this->respond($trip);
    }

    public function crewOptions(Request $request, Trip $trip): JsonResponse
    {
        $this->allowAssign($request, $trip);

        return response()->json(['data' => $this->orders->options($trip)->map(fn (array $row) => [
            'crewMemberId' => $row['member']->id, 'name' => $row['member']->name, 'role' => $row['member']->role->value,
            'present' => $row['present'], 'driverIssues' => $row['driver'], 'helperIssues' => $row['helper'],
        ])->all()]);
    }

    public function assignCrew(Request $request, Trip $trip): JsonResponse
    {
        $this->allowAssign($request, $trip);
        $data = $request->validate([
            'expected_updated_at' => ['required', 'date'],
            'crew' => ['required', 'array', 'min:1', 'max:10'],
            'crew.*' => ['array:crew_member_id,role'],
            'crew.*.crew_member_id' => ['required', 'uuid', 'distinct', Rule::exists('crew_members', 'id')],
            'crew.*.role' => ['required', Rule::enum(CrewRole::class)],
        ]);
        if (collect($data['crew'])->where('role', CrewRole::Driver->value)->count() !== 1) {
            throw ValidationException::withMessages(['crew' => [Language::pick('Pilih tepat satu sopir.', 'Choose exactly one driver.')]]);
        }

        return $this->respond($this->orders->assignCrew($trip, $request->user(), $data['crew'], $data['expected_updated_at']));
    }

    private function allowAssign(Request $request, Trip $trip): void
    {
        abort_unless($request->user()->can('assign', $trip), 403);
        abort_if($trip->spk_no === null, 404);
    }

    private function respond(Trip $trip): JsonResponse
    {
        abort_if($trip->spk_no === null, 404);
        $trip->load(['plan', 'vehicle', 'crew.member', 'stops.location', 'loadingLocation', 'jobs.shipment.request.items']);

        return response()->json(['data' => $this->head($trip) + [
            'canChooseCrew' => $this->orders->isOpen($trip),
            'updatedAt' => $trip->updated_at->toIso8601String(),
            'approvedAt' => $trip->plan->approved_at?->toIso8601String(),
            'loadingLocation' => $trip->loadingLocation?->name,
            'loadingPoint' => $trip->loading_point,
            'loadingAt' => $trip->loading_at?->toIso8601String(),
            'loadingNotes' => $trip->loading_notes,
            'notes' => $trip->plan->notes,
            'stopList' => $trip->stops->map(fn (TripStop $s) => ['seq' => $s->seq, 'role' => $s->role->value, 'label' => $s->label, 'address' => $s->location?->address === 'Belum diisi' ? null : $s->location?->address])->values(),
            'goods' => $trip->jobs->filter(fn (TripJob $j) => $j->shipment !== null && $j->shipment->status !== ShipmentStatus::Cancelled)->flatMap(fn (TripJob $j) => $this->lines($j))->values(),
        ]]);
    }

    /** @return list<array<string, mixed>> */
    private function lines(TripJob $job): array
    {
        $request = $job->shipment->request;
        $items = $request->items->keyBy('id');

        return array_values(array_map(fn (array $line) => [
            'requestCode' => $request->code, 'refNo' => $request->business_ref_no,
            'item' => $items->get($line['request_item_id'])?->description, 'qty' => (float) $line['qty'], 'uom' => $items->get($line['request_item_id'])?->uom,
        ], $job->shipment->planned_qty ?? []));
    }

    /** @return array<string, mixed> */
    private function head(Trip $trip): array
    {
        return [
            'id' => $trip->id, 'spkNo' => $trip->spk_no, 'tripCode' => $trip->code, 'status' => $trip->status->value,
            'plan' => ['id' => $trip->plan_id, 'code' => $trip->plan->code],
            'tripDate' => $trip->trip_date->toDateString(),
            'departAt' => $trip->scheduled_depart_at?->toIso8601String(), 'returnAt' => $trip->planned_return_at?->toIso8601String(),
            'vehicle' => $trip->vehicle === null ? null : ['plateNo' => $trip->vehicle->plate_no, 'type' => $trip->vehicle->type],
            'crew' => $trip->crew->map(fn (TripCrew $c) => ['crewMemberId' => $c->crew_member_id, 'name' => $c->member?->name, 'role' => $c->role->value])->values(),
            'route' => $trip->stops->sortBy('seq')->pluck('label')->values(),
        ];
    }
}
