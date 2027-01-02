<?php

namespace App\Domain\Field\Trips\Services;

use App\Domain\Field\Models\FieldEvent;
use App\Domain\Field\Models\FieldUpload;
use App\Domain\Field\Models\TripAssignmentHistory;
use App\Domain\Planning\Enums\TripStatus;
use App\Domain\Planning\Models\Trip;
use App\Domain\Readiness\Models\ChecklistItem;
use App\Domain\Readiness\Models\TripCheckIn;
use App\Domain\Readiness\Models\TripChecklist;
use App\Domain\Readiness\Models\TripLoadingCheck;
use App\Domain\Readiness\Services\StartGate;
use App\Domain\Requests\Models\RequestItem;
use App\Models\User;
use App\Support\BusinessDay;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * What a driver or helper may see of the day's work (API-SPEC 5.10, SR-41): trips where the caller is the driver or on
 * the crew, from today to 7 days ahead plus anything still on the road. Draft and planned trips are not shown. Nothing of
 * another user is returned (crew entries carry name and role only, no phone or licence).
 */
class FieldTripQuery
{
    private const HORIZON_DAYS = 7;

    /** How many days a trip that did not depart stays visible to its crew. */
    private const LATE_DAYS = 7;

    private const VISIBLE = [TripStatus::Assigned, TripStatus::Ready, TripStatus::InTransit, TripStatus::PartiallyCompleted, TripStatus::Completed, TripStatus::Returned, TripStatus::Cancelled];

    public function __construct(private readonly StartGate $gate) {}

    /** @return array{trips: list<array<string, mixed>>, removed: list<string>, serverTime: string} */
    public function list(User $user, ?Carbon $since): array
    {
        $now = now();
        $query = $this->mine($user)->whereIn('status', array_map(fn ($s) => $s->value, self::VISIBLE))
            ->where(fn (Builder $q) => $q
                ->whereBetween('trip_date', [BusinessDay::today()->toDateString(), BusinessDay::today()->addDays(self::HORIZON_DAYS)->toDateString()])
                ->orWhereIn('status', [TripStatus::InTransit->value, TripStatus::PartiallyCompleted->value])
                // A trip that could not leave on its day stays on the phone, so it can still depart.
                ->orWhere(fn (Builder $late) => $late->whereIn('status', [TripStatus::Assigned->value, TripStatus::Ready->value])
                    ->whereBetween('trip_date', [BusinessDay::today()->subDays(self::LATE_DAYS)->toDateString(), BusinessDay::today()->toDateString()])))
            ->orderBy('scheduled_depart_at')->orderBy('code');

        if ($since !== null) {
            // Times are whole seconds: without the overlap a change in the same second as the last poll is never sent.
            $since = $since->copy()->subSeconds(2);
            $query->where(fn (Builder $q) => $q
                ->where('trips.updated_at', '>', $since)
                ->orWhereHas('plan', fn (Builder $p) => $p->where('updated_at', '>', $since))
                ->orWhereExists(fn ($e) => $e->selectRaw('1')->from('trip_check_ins')->whereColumn('trip_check_ins.trip_id', 'trips.id')->where('trip_check_ins.received_at', '>', $since))
                ->orWhereExists(fn ($e) => $e->selectRaw('1')->from('field_events')->whereColumn('field_events.trip_id', 'trips.id')->where('field_events.received_at', '>', $since)));
        }

        $removed = $since === null ? [] : TripAssignmentHistory::query()->where('user_id', $user->id)->where('removed_at', '>', $since)
            ->pluck('trip_id')->unique()->diff($this->mine($user)->pluck('trips.id'))->values()->all();

        return [
            'trips' => $query->get()->map(fn (Trip $trip) => $this->present($trip, $user, false))->all(),
            'removed' => array_values(array_map('strval', $removed)),
            'checklistTemplate' => $this->checklistTemplate(),
            'serverTime' => $now->toIso8601String(),
        ];
    }

    /**
     * Active pre-trip checklist items in display order (T-083): the field app keeps them offline and must answer every
     * active item exactly once in `checklist.submit` (ChecklistSubmitService).
     *
     * @return list<array{key: string, label: string, critical: bool}>
     */
    public function checklistTemplate(): array
    {
        return ChecklistItem::query()->where('is_active', true)->orderBy('sort_order')->orderBy('item_key')->get()
            ->map(fn (ChecklistItem $item) => ['key' => $item->item_key, 'label' => $item->label, 'critical' => (bool) $item->critical])
            ->values()->all();
    }

    public function find(User $user, string $id): ?Trip
    {
        return $this->mine($user)->where('trips.id', $id)->first();
    }

    /** @return array<string, mixed> */
    public function present(Trip $trip, User $user, bool $withEvents): array
    {
        $trip->loadMissing(['plan', 'vehicle', 'crew.member', 'stops.location']);
        $checkedIn = TripCheckIn::query()->where('trip_id', $trip->id)->pluck('crew_member_id')->all();
        $gate = $this->gate->evaluate($trip);
        $loading = TripLoadingCheck::query()->where('trip_id', $trip->id)->first();

        $out = [
            'id' => $trip->id, 'code' => $trip->code, 'planVersion' => $trip->plan?->version, 'status' => $trip->status->value,
            'date' => $trip->trip_date?->toDateString(), 'shift' => $trip->shift, 'plannedStart' => $trip->scheduled_depart_at?->toIso8601String(),
            'actualDepartAt' => $trip->actual_depart_at?->toIso8601String(), 'actualReturnAt' => $trip->actual_return_at?->toIso8601String(),
            'vehicle' => $trip->vehicle === null ? null : ['plate' => $trip->vehicle->plate_no, 'type' => $trip->vehicle->type],
            'crew' => $trip->crew->map(fn ($c) => [
                'id' => $c->crew_member_id, 'name' => $c->member?->name, 'role' => $c->role->value, 'checkedIn' => in_array($c->crew_member_id, $checkedIn, true),
            ])->values()->all(),
            'stops' => $this->stops($trip),
            'readiness' => [
                'checklistDone' => $trip->vehicle_id !== null && TripChecklist::query()->where('trip_id', $trip->id)->where('vehicle_id', $trip->vehicle_id)->exists(),
                'loadingCheck' => $loading?->result ?? ($gate->loadingCheckRequired ? 'missing' : 'not_required'),
                'downtime' => in_array('VEHICLE_DOWNTIME', $gate->reasons, true),
                'startable' => $gate->startable() && $trip->driver_id === $user->id && $trip->actual_depart_at === null,
                'reasons' => $gate->reasons,
            ],
        ];
        if ($withEvents) {
            $out['events'] = FieldEvent::query()->where('trip_id', $trip->id)->where('status', FieldEvent::STATUS_ACCEPTED)->orderBy('received_at')
                ->get(['client_event_id', 'type', 'client_at', 'received_at', 'stop_id'])
                ->map(fn ($e) => [
                    'clientEventId' => $e->client_event_id, 'type' => $e->type, 'stopId' => $e->stop_id,
                    'clientAt' => $e->client_at->toIso8601String(), 'receivedAt' => $e->received_at->toIso8601String(), 'status' => 'accepted',
                ])->all();
        }

        return $out;
    }

    /**
     * Stops with what the crew already did there (T-083): the accepted `stop.complete` (result and time) and the
     * attached evidence counts. One query each per trip.
     *
     * @return list<array<string, mixed>>
     */
    private function stops(Trip $trip): array
    {
        $completions = FieldEvent::query()->where('trip_id', $trip->id)->where('type', 'stop.complete')
            ->where('status', FieldEvent::STATUS_ACCEPTED)->get(['stop_id', 'payload', 'client_at'])->keyBy('stop_id');
        $evidence = FieldUpload::query()->where('trip_id', $trip->id)->whereNotNull('attached_event_id')
            ->selectRaw('stop_id, kind, count(*) as n')->groupBy('stop_id', 'kind')->get();

        return $trip->stops->map(function ($stop) use ($completions, $evidence) {
            $done = $completions->get($stop->id);
            $count = fn (string $kind) => (int) ($evidence->first(fn ($e) => $e->stop_id === $stop->id && $e->kind === $kind)?->n ?? 0);

            return $this->stop($stop) + [
                'completion' => $done === null ? null : ['result' => $done->payload['result'] ?? null, 'at' => $done->client_at->toIso8601String()],
                'evidence' => ['photos' => $count(FieldUpload::KIND_PHOTO), 'signature' => $count(FieldUpload::KIND_SIGNATURE) > 0],
            ];
        })->values()->all();
    }

    /** @return array<string, mixed> */
    private function stop(mixed $stop): array
    {
        $loc = $stop->location;
        $items = $loc?->distribution_request_id === null ? [] : RequestItem::query()->where('distribution_request_id', $loc->distribution_request_id)
            ->orderBy('line_no')->get(['id', 'description', 'qty', 'uom'])
            ->map(fn ($i) => ['id' => $i->id, 'description' => $i->description, 'qty' => $i->qty, 'uom' => $i->uom])->all();

        return [
            'id' => $stop->id, 'seq' => $stop->seq, 'role' => $stop->role->value, 'label' => $stop->label,
            'address' => $loc?->address,
            'mapUrl' => $loc?->lat !== null && $loc?->lng !== null ? 'https://www.google.com/maps/search/?api=1&query='.$loc->lat.','.$loc->lng : null,
            'contactName' => $loc?->contact_name, 'contactPhone' => $loc?->contact_phone,
            'window' => $loc === null ? null : ['start' => $loc->time_window_start, 'end' => $loc->time_window_end],
            'arrivedAt' => $stop->arrived_at?->toIso8601String(), 'departedAt' => $stop->departed_at?->toIso8601String(),
            'items' => $items,
        ];
    }

    /** @return Builder<Trip> trips where the user is the driver or on the crew */
    private function mine(User $user): Builder
    {
        return Trip::query()->where(fn (Builder $q) => $q
            ->where('trips.driver_id', $user->id)
            ->orWhereHas('crew.member', fn (Builder $m) => $m->where('user_id', $user->id)));
    }
}
