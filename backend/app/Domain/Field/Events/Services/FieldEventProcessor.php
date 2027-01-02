<?php

namespace App\Domain\Field\Events\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Field\Models\FieldAssistSession;
use App\Domain\Field\Models\FieldEvent;
use App\Domain\Field\Models\FieldEventDiscard;
use App\Domain\Field\Models\FieldEventReview;
use App\Domain\Field\Models\FieldUpload;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Enums\TripStatus;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;
use App\Domain\Planning\Models\TripStop;
use App\Domain\Planning\Services\DeliveryProgress;
use App\Domain\Readiness\Services\CheckInService;
use App\Domain\Readiness\Services\ChecklistSubmitService;
use App\Domain\Readiness\Services\StartGate;
use App\Domain\Requests\Models\RequestItem;
use App\Models\User;
use App\Support\Errors\ApiProblem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Ordered, idempotent replay of field events (API-SPEC 5.10 `POST /field/events/batch`, ADR-0006 D6/D8/D9).
 *
 * One transaction per event, each under the trip row lock (`lockForUpdate`), so two devices of one trip serialise.
 * A rejected event is stored (`status` rejected, `code`), later events of the SAME trip in the batch are stored as
 * `blocked` (DEPENDS_ON_REJECTED_EVENT) while other trips go on. A replayed `client_event_id` returns the stored result
 * and changes nothing (`duplicate`); the same id with another payload is `EVENT_ID_REUSED` (nothing stored: the unique
 * key (user, client_event_id) is taken). An event for a trip the caller is not on is `TRIP_NOT_FOUND` and is not stored
 * (nothing of that trip may be written for a stranger). The effect of an event runs in a savepoint: when it throws, the
 * savepoint rolls back and the rejection is written instead. Events are immutable once stored.
 */
class FieldEventProcessor
{
    /** Device clock more than 5 minutes away from the server clock at send time raises the CLOCK_SKEW warning. */
    public const CLOCK_SKEW_WARN_MS = 300_000;

    /** Check-in opens this many hours before the planned start (OQ-3). */
    private const CHECKIN_OPENS_HOURS_BEFORE = 3;

    private const TERMINAL = [TripStatus::Completed, TripStatus::Returned, TripStatus::Closed];

    private const NOT_STARTABLE = [TripStatus::Draft, TripStatus::Planned];

    private const PERMISSIONS = [
        'checkin' => 'field:checkin',
        'checklist.submit' => 'field:checklist',
        'trip.start' => 'field:trip-start-finish',
        'trip.finish' => 'field:trip-start-finish',
        'stop.arrive' => 'field:stop-events',
        'stop.complete' => 'field:stop-events',
        'stop.depart' => 'field:stop-events',
        'evidence.attach' => 'field:stop-events',
    ];

    public function __construct(
        private readonly StartGate $gate,
        private readonly CheckInService $checkIns,
        private readonly ChecklistSubmitService $checklists,
        private readonly DeliveryProgress $progress,
    ) {}

    /**
     * @param  list<array<string, mixed>>  $events  structurally validated by the controller
     * @return list<array<string, mixed>>
     */
    public function processBatch(User $actor, ?PersonalAccessToken $token, Carbon $sentAt, array $events, ?FieldAssistSession $assist = null): array
    {
        $skewMs = (int) ($sentAt->getTimestampMs() - now()->getTimestampMs());
        $blocked = [];
        $results = [];
        foreach ($events as $event) {
            $tripId = strtolower((string) $event['trip_id']);
            $result = $this->one($actor, $token, $skewMs, $event, isset($blocked[$tripId]), $assist);
            if (in_array($result['status'], ['rejected', 'blocked'], true) || ($result['status'] === 'duplicate' && ($result['storedStatus'] ?? 'accepted') !== 'accepted')) {
                $blocked[$tripId] = true;
            }
            $results[] = $result;
        }

        return $results;
    }

    /** @param  array<string, mixed>  $e */
    private function one(User $actor, ?PersonalAccessToken $token, int $skewMs, array $e, bool $tripBlocked, ?FieldAssistSession $assist = null): array
    {
        $cid = strtolower((string) $e['client_event_id']);
        $tripId = strtolower((string) $e['trip_id']);
        $hash = $this->hash($e);

        $existing = FieldEvent::query()->where('user_id', $actor->id)->where('client_event_id', $cid)->first();
        if ($existing !== null) {
            return $this->replay($existing, $hash);
        }
        if ($this->assignedTrip($actor, $tripId) === null) {
            return $this->unstored($cid, ApiProblem::of('TRIP_NOT_FOUND'));
        }

        return DB::transaction(function () use ($actor, $token, $skewMs, $e, $cid, $tripId, $hash, $tripBlocked, $assist) {
            $trip = Trip::query()->lockForUpdate()->find($tripId);
            if ($trip === null || ! $this->isAssigned($actor, $trip)) {
                return $this->unstored($cid, ApiProblem::of('TRIP_NOT_FOUND'));
            }
            // Re-read under the lock: a second device may have stored this id while we waited.
            $existing = FieldEvent::query()->where('user_id', $actor->id)->where('client_event_id', $cid)->first();
            if ($existing !== null) {
                return $this->replay($existing, $hash);
            }

            $clientAt = Carbon::parse((string) $e['client_at'])->setTimezone((string) config('app.timezone'));
            $ctx = [
                'client_event_id' => $cid, 'type' => (string) $e['type'], 'plan_version' => (int) $e['plan_version'], 'payload' => $e['payload'] ?? [],
                'hash' => $hash, 'client_at' => $clientAt, 'skew' => $skewMs,
                'late' => $this->isLate($actor, $token, $assist, $clientAt),
                'assist' => $assist,
                'token_id' => is_numeric($token?->id) ? (int) $token->id : null, 'device_id' => $token?->device_id !== null ? strtolower((string) $token->device_id) : null,
                'on_behalf_of' => $e['on_behalf_of'] ?? null,
            ];

            if ($tripBlocked) {
                return $this->result($this->store($actor, $trip, $ctx, null, null, FieldEvent::STATUS_BLOCKED, ApiProblem::of('DEPENDS_ON_REJECTED_EVENT')), $skewMs);
            }

            try {
                $row = DB::transaction(fn () => $this->apply($actor, $trip, $ctx));

                return $this->result($row, $skewMs);
            } catch (ApiProblem $problem) {
                if ($problem->errorCode === 'STOP_ALREADY_COMPLETED' && $this->saysTheSameAgain($actor, $trip, $ctx)) {
                    // Nothing is stored and nothing is blocked: the phone drops its copy and sends the rest.
                    return ['client_event_id' => $cid, 'status' => 'duplicate', 'storedStatus' => FieldEvent::STATUS_ACCEPTED, 'code' => null, 'message' => null, 'receivedAt' => now()->toIso8601String()];
                }

                return $this->result($this->store($actor, $trip, $ctx, null, null, FieldEvent::STATUS_REJECTED, $problem), $skewMs);
            } catch (ValidationException $validation) {
                $message = (string) collect($validation->errors())->flatten()->first();

                return $this->result($this->store($actor, $trip, $ctx, null, null, FieldEvent::STATUS_REJECTED, ApiProblem::of('VALIDATION_FAILED'), $message), $skewMs);
            }
        });
    }

    /** A button pressed twice: the same person already reported exactly this for the stop, under another event id. */
    private function saysTheSameAgain(User $actor, Trip $trip, array $ctx): bool
    {
        $payload = $this->sorted(self::storablePayload($ctx['type'], $ctx['payload']));

        return FieldEvent::query()->where('trip_id', $trip->id)->where('user_id', $actor->id)->where('type', $ctx['type'])
            ->where('status', FieldEvent::STATUS_ACCEPTED)->get()
            ->contains(fn (FieldEvent $e) => $this->sorted((array) $e->payload) == $payload);
    }

    /** Runs inside a savepoint: stores the accepted event, then its effect. Anything thrown rolls both back. */
    private function apply(User $actor, Trip $trip, array $ctx): FieldEvent
    {
        $type = $ctx['type'];
        if ($ctx['assist'] !== null && $ctx['client_at']->gt($ctx['assist']->issued_at)) { // T-076 (SP 4.6 c5): nothing recorded after the Supervisor took the phone
            throw ApiProblem::of('CLIENT_AT_AFTER_ASSIST');
        }
        $trip->loadMissing(['plan', 'vehicle']);

        if (! $actor->hasPermission(self::PERMISSIONS[$type])) {
            throw in_array($type, ['trip.start', 'trip.finish'], true) ? ApiProblem::of('ONLY_DRIVER_CAN_START') : ApiProblem::of('FORBIDDEN');
        }
        if ($trip->status === TripStatus::Cancelled || $trip->plan?->status === PlanStatus::Cancelled) {
            throw ApiProblem::of('TRIP_CANCELLED');
        }
        if ($trip->plan === null || (int) $ctx['plan_version'] !== $trip->plan->version) {
            throw ApiProblem::of('PLAN_CHANGED');
        }
        if ($trip->plan->status !== PlanStatus::Active || in_array($trip->status, self::NOT_STARTABLE, true)) {
            throw ApiProblem::of('TRIP_NOT_ASSIGNED');
        }
        if (in_array($trip->status, self::TERMINAL, true)) {
            throw ApiProblem::of('TRIP_STATE_INVALID', ['status' => $trip->status->value]);
        }

        $behalf = $this->onBehalfMember($actor, $trip, $type, $ctx['on_behalf_of']);
        $payload = $this->validatedPayload($type, (array) $ctx['payload']);
        $stop = null;
        if (in_array($type, ['stop.arrive', 'stop.complete', 'stop.depart', 'evidence.attach'], true)) {
            if ($trip->actual_depart_at === null) {
                throw ApiProblem::of('TRIP_NOT_STARTED');
            }
            $stop = TripStop::query()->where('trip_id', $trip->id)->where('id', strtolower((string) $payload['stop_id']))->first()
                ?? throw ApiProblem::of('NOT_FOUND');
        }

        $row = $this->store($actor, $trip, $ctx, $stop, $behalf, FieldEvent::STATUS_ACCEPTED);
        $at = $ctx['client_at']->gt(now()) ? now() : $ctx['client_at'];

        match ($type) {
            'checkin' => $this->checkIn($actor, $trip, $behalf, $ctx, $row),
            'checklist.submit' => $this->checklists->submit($trip, $actor, $payload['items'], $ctx['client_at'], $row->id),
            'trip.start' => $this->start($actor, $trip, $at),
            'trip.finish' => $this->finish($actor, $trip, $at),
            'stop.arrive' => $this->arrive($stop, $trip, $at, $row),
            'stop.depart' => $this->depart($stop, $at),
            'stop.complete' => $this->complete($actor, $stop, $trip, $payload, $row, $at),
            'evidence.attach' => $this->attach($actor, $trip, $stop, $payload, $row),
        };

        if ($behalf !== null || $ctx['assist'] !== null) {
            // Flagged for Supervisor review (T-076 decides); the event row itself stays unchanged.
            FieldEventReview::query()->forceCreate(['field_event_id' => $row->id, 'needs_review' => true]);
        }

        return $row;
    }

    // --- effects -----------------------------------------------------------------------------------------------

    private function checkIn(User $actor, Trip $trip, ?CrewMember $behalf, array $ctx, FieldEvent $row): void
    {
        $member = $behalf ?? CrewMember::query()->where('user_id', $actor->id)
            ->whereIn('id', TripCrew::query()->where('trip_id', $trip->id)->pluck('crew_member_id'))->first();
        if ($member === null) {
            throw ValidationException::withMessages(['crew_member_id' => 'Anda tidak ditugaskan pada perjalanan ini.']);
        }
        if ($trip->scheduled_depart_at !== null && $ctx['client_at']->lt($trip->scheduled_depart_at->copy()->subHours(self::CHECKIN_OPENS_HOURS_BEFORE))) {
            throw ApiProblem::of('CHECKIN_TOO_EARLY', ['n' => self::CHECKIN_OPENS_HOURS_BEFORE]);
        }
        $this->checkIns->checkIn($trip, $member, $actor, $ctx['client_at'], $row->id);
    }

    private function start(User $actor, Trip $trip, Carbon $at): void
    {
        if ($trip->actual_depart_at !== null) {
            throw ApiProblem::of('TRIP_ALREADY_STARTED');
        }
        $reasons = $this->gate->evaluate($trip, $actor)->reasons;
        if ($reasons !== []) {
            throw match ($reasons[0]) {
                'ONLY_DRIVER_CAN_START' => ApiProblem::of('ONLY_DRIVER_CAN_START'),
                'VEHICLE_DOWNTIME' => ApiProblem::of('VEHICLE_DOWNTIME'),
                'CHECKLIST_INCOMPLETE' => ApiProblem::of('CHECKLIST_INCOMPLETE'),
                'CREW_NOT_CHECKED_IN' => ApiProblem::of('CREW_NOT_CHECKED_IN'),
                'LOADING_INCOMPLETE' => ApiProblem::of('LOADING_INCOMPLETE'),
                default => ApiProblem::of('LOADING_CHECK_MISSING'),
            };
        }
        $trip->forceFill(['actual_depart_at' => $at, 'status' => TripStatus::InTransit])->save();
        AuditLogger::record('trip.started', $trip, null, ['trip' => $trip->code, 'actual_depart_at' => $at->toIso8601String()], $actor->id);
        $this->progress->departed($trip, $actor);
    }

    private function finish(User $actor, Trip $trip, Carbon $at): void
    {
        if ($trip->actual_depart_at === null) {
            throw ApiProblem::of('TRIP_NOT_STARTED');
        }
        $trip->forceFill(['actual_return_at' => $at->lt($trip->actual_depart_at) ? $trip->actual_depart_at : $at, 'status' => TripStatus::Returned])->save();
        AuditLogger::record('trip.finished', $trip, null, ['trip' => $trip->code], $actor->id);
        $this->progress->returned($trip, $actor);
    }

    private function arrive(TripStop $stop, Trip $trip, Carbon $at, FieldEvent $row): void
    {
        $this->assertNotCompleted($stop, $trip, $row);
        if ($stop->arrived_at === null) {
            $stop->forceFill(['arrived_at' => $at])->save();
        }
    }

    private function depart(TripStop $stop, Carbon $at): void
    {
        if ($stop->arrived_at === null) {
            throw ValidationException::withMessages(['stop_id' => 'Belum tiba di titik ini.']);
        }
        if ($stop->departed_at === null) {
            $stop->forceFill(['departed_at' => $at])->save();
        }
    }

    private function complete(User $actor, TripStop $stop, Trip $trip, array $payload, FieldEvent $row, Carbon $at): void
    {
        $this->assertNotCompleted($stop, $trip, $row);
        $ids = collect($payload['items'] ?? [])->pluck('request_item_id')->map(fn ($id) => strtolower((string) $id))->unique()->values();
        if ($ids->isNotEmpty()) {
            $requestId = $stop->location?->distribution_request_id;
            $known = $requestId === null ? 0 : RequestItem::query()->where('distribution_request_id', $requestId)->whereIn('id', $ids->all())->count();
            if ($known !== $ids->count()) {
                throw ApiProblem::of('NOT_FOUND');
            }
        }
        $this->progress->stopCompleted($trip, $stop, $at, $actor);
    }

    private function assertNotCompleted(TripStop $stop, Trip $trip, FieldEvent $current): void
    {
        $done = FieldEvent::query()->where('id', '!=', $current->id)->where('trip_id', $trip->id)->where('stop_id', $stop->id)
            ->where('type', 'stop.complete')->where('status', FieldEvent::STATUS_ACCEPTED)->exists();
        if ($done) {
            throw ApiProblem::of('STOP_ALREADY_COMPLETED');
        }
    }

    private function attach(User $actor, Trip $trip, TripStop $stop, array $payload, FieldEvent $row): void
    {
        $upload = FieldUpload::query()->where('id', strtolower((string) $payload['upload_id']))->where('user_id', $actor->id)
            ->where('trip_id', $trip->id)->where('stop_id', $stop->id)->where('kind', $payload['kind'])->first()
            ?? throw ApiProblem::of('NOT_FOUND');
        if ($upload->attached_event_id !== null) {
            throw ApiProblem::of('CONFLICT');
        }
        $upload->forceFill(['attached_event_id' => $row->id])->save();
    }

    // --- rules -------------------------------------------------------------------------------------------------

    /** On behalf: only for a crew member without login on this trip, recorded by the trip's driver; never start, finish or checklist. */
    private function onBehalfMember(User $actor, Trip $trip, string $type, ?string $crewId): ?CrewMember
    {
        if ($crewId === null || $crewId === '') {
            return null;
        }
        if (in_array($type, ['trip.start', 'trip.finish', 'checklist.submit'], true)) {
            throw ApiProblem::of('ON_BEHALF_NOT_ALLOWED');
        }
        $member = CrewMember::query()->where('id', strtolower($crewId))->first();
        $onTrip = $member !== null && TripCrew::query()->where('trip_id', $trip->id)->where('crew_member_id', $member->id)->exists();
        if ($member === null || ! $onTrip || $member->user_id !== null || $trip->driver_id === null || $trip->driver_id !== $actor->id) {
            throw ApiProblem::of('ON_BEHALF_NOT_ALLOWED');
        }

        return $member;
    }

    /** @return array<string, mixed> */
    private function validatedPayload(string $type, array $payload): array
    {
        $rules = match ($type) {
            'checklist.submit' => [
                'items' => ['required', 'array', 'min:1', 'max:100'],
                'items.*.key' => ['required', 'string', 'max:60', 'distinct'],
                'items.*.ok' => ['required', 'boolean'],
                'items.*.note' => ['nullable', 'string', 'max:255'],
            ],
            'stop.arrive', 'stop.depart' => ['stop_id' => ['required', 'uuid']],
            'stop.complete' => [
                'stop_id' => ['required', 'uuid'],
                'result' => ['required', 'in:delivered,partial,failed,picked_up'],
                'items' => ['nullable', 'array', 'max:200'],
                'items.*.request_item_id' => ['required', 'uuid'],
                'items.*.actual_qty' => ['required', 'numeric', 'min:0'],
                'exception_reason' => ['nullable', 'string', 'max:255'],
            ],
            'evidence.attach' => [
                'stop_id' => ['required', 'uuid'],
                'kind' => ['required', 'in:photo,signature'],
                'upload_id' => ['required', 'uuid'],
            ],
            default => [],
        };
        $validator = Validator::make($payload, $rules);
        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $payload;
    }

    // --- storage and results -----------------------------------------------------------------------------------

    private function store(User $actor, Trip $trip, array $ctx, ?TripStop $stop, ?CrewMember $behalf, string $status, ?ApiProblem $problem = null, ?string $message = null): FieldEvent
    {
        // A rejected event may name a stop or crew member that does not exist: the foreign keys must not be fed with it.
        $stopId = $stop?->id ?? $this->existingStopId($trip, $ctx['payload']);
        $behalfId = $behalf?->id;

        return FieldEvent::query()->forceCreate([
            'user_id' => $actor->id, 'client_event_id' => $ctx['client_event_id'], 'trip_id' => $trip->id, 'stop_id' => $stopId,
            'on_behalf_of' => $behalfId, 'on_behalf' => $behalfId !== null, 'type' => $ctx['type'], 'plan_version' => $ctx['plan_version'],
            'payload' => self::storablePayload($ctx['type'], $ctx['payload']), 'payload_hash' => $ctx['hash'], 'status' => $status,
            'code' => $problem?->errorCode, 'message' => $problem === null ? null : mb_substr($message ?? $problem->getMessage(), 0, 255),
            'client_at' => $ctx['client_at'], 'received_at' => now(), 'clock_skew_ms' => $ctx['skew'],
            'assist_session_id' => $ctx['assist']?->id, 'late_after_token_expiry' => $ctx['late'], 'token_id' => $ctx['token_id'], 'device_id' => $ctx['device_id'],
        ]);
    }

    /**
     * Known payload keys per event type: top-level keys, and the keys of each `items` row (T-086, S5-03, ST-91).
     *
     * @var array<string, array{0: list<string>, 1: list<string>}>
     */
    private const PAYLOAD_KEYS = [
        'checklist.submit' => [['items'], ['key', 'ok', 'note']],
        'stop.arrive' => [['stop_id'], []],
        'stop.depart' => [['stop_id'], []],
        'stop.complete' => [['stop_id', 'result', 'items', 'exception_reason'], ['request_item_id', 'actual_qty']],
        'evidence.attach' => [['stop_id', 'kind', 'upload_id'], []],
    ];

    /**
     * What is stored and later shown to supervisors: only the keys the type defines (accepted AND rejected rows).
     * Unknown keys a client sends are dropped, never persisted. The hash stays over the raw event, so an identical
     * resend is still recognised as a replay.
     *
     * @return array<string, mixed>
     */
    public static function storablePayload(string $type, mixed $payload): array
    {
        if (! is_array($payload)) {
            return [];
        }
        [$top, $item] = self::PAYLOAD_KEYS[$type] ?? [[], []];
        $out = array_intersect_key($payload, array_flip($top));
        if (isset($out['items']) && is_array($out['items'])) {
            $out['items'] = array_values(array_map(
                fn ($row) => is_array($row) ? array_intersect_key($row, array_flip($item)) : null,
                array_slice($out['items'], 0, 200),
            ));
        }

        return $out;
    }

    private function existingStopId(Trip $trip, mixed $payload): ?string
    {
        $id = is_array($payload) ? ($payload['stop_id'] ?? null) : null;
        if (! is_string($id) || preg_match('/^[0-9a-fA-F-]{36}$/', $id) !== 1) {
            return null;
        }

        return TripStop::query()->where('trip_id', $trip->id)->where('id', strtolower($id))->value('id');
    }

    /** @return array<string, mixed> */
    private function result(FieldEvent $row, int $skewMs): array
    {
        $result = [
            'client_event_id' => $row->client_event_id,
            'status' => $row->status,
            'serverEventId' => $row->id,
            'receivedAt' => $row->received_at->toIso8601String(),
        ];
        if ($row->code !== null) {
            $result['code'] = $row->code;
            $result['message'] = $row->message;
        }
        if (abs($skewMs) > self::CLOCK_SKEW_WARN_MS) {
            $result['warnings'] = ['CLOCK_SKEW'];
        }
        if ($row->late_after_token_expiry) {
            $result['lateAfterTokenExpiry'] = true;
        }
        if ($row->on_behalf) {
            $result['onBehalf'] = true;
        }
        if ($row->assist_session_id !== null) {
            $result['uploadedByAssist'] = $row->assistSession?->supervisor_user_id;
        }

        return $result;
    }

    /**
     * Late = recorded after the token it was recorded under expired. An assist upload has no field token of its own:
     * the driver's latest token on the same device stands in for it (none known: not flagged).
     */
    private function isLate(User $actor, ?PersonalAccessToken $token, ?FieldAssistSession $assist, Carbon $clientAt): bool
    {
        if ($assist !== null) {
            $expires = PersonalAccessToken::query()->where('tokenable_type', $actor->getMorphClass())->where('tokenable_id', $actor->getKey())
                ->where('device_id', $assist->device_id)->max('expires_at');

            return $expires !== null && $clientAt->gt(Carbon::parse($expires, (string) config('app.timezone')));
        }

        return $token?->expires_at !== null && $clientAt->gt($token->expires_at);
    }

    /**
     * Discard notices (ADR-0006 D9) for `$user`, in one transaction. 409 CONFLICT for the whole call when a listed id is an
     * accepted event or a still valid `trip.start`. `$assist` marks a notice uploaded through the assist flow.
     *
     * @param  list<array<string, mixed>>  $discards
     * @return list<array<string, string>>
     */
    public function recordDiscards(User $user, array $discards, ?FieldAssistSession $assist = null): array
    {
        return DB::transaction(function () use ($user, $discards, $assist) {
            $results = [];
            foreach ($discards as $d) {
                $cid = strtolower($d['client_event_id']);
                $trip = Trip::query()->find(strtolower($d['trip_id']));
                $assigned = $trip !== null && $this->isAssigned($user, $trip);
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
                $row->forceFill(['user_id' => $user->id, 'received_at' => now(), 'assist_session_id' => $assist?->id])->save();
                AuditLogger::record('field.event_discarded', $row, null, [
                    'trip' => $trip->code, 'type' => $d['type'], 'reason' => $d['reason'], 'client_event_id' => $cid,
                ] + ($assist === null ? [] : ['assistSessionId' => $assist->id]), $assist?->supervisor_user_id ?? $user->id);
                $results[] = ['client_event_id' => $cid, 'status' => 'recorded', 'receivedAt' => $row->received_at->toIso8601String()];
            }

            return $results;
        });
    }

    /** @return array<string, mixed> */
    private function replay(FieldEvent $existing, string $hash): array
    {
        if (! hash_equals($existing->payload_hash, $hash)) {
            return $this->unstored($existing->client_event_id, ApiProblem::of('EVENT_ID_REUSED'));
        }

        return ['status' => 'duplicate', 'storedStatus' => $existing->status] + $this->result($existing, 0);
    }

    /** @return array<string, mixed> a rejection that is not stored (nothing may be written for it) */
    private function unstored(string $cid, ApiProblem $problem): array
    {
        return [
            'client_event_id' => $cid, 'status' => 'rejected', 'code' => $problem->errorCode, 'message' => $problem->getMessage(),
            'receivedAt' => now()->toIso8601String(),
        ];
    }

    private function assignedTrip(User $actor, string $tripId): ?Trip
    {
        $trip = Trip::query()->find($tripId);

        return $trip !== null && $this->isAssigned($actor, $trip) ? $trip : null;
    }

    private function isAssigned(User $actor, Trip $trip): bool
    {
        return $trip->driver_id === $actor->id
            || TripCrew::query()->where('trip_id', $trip->id)->whereHas('member', fn ($m) => $m->where('user_id', $actor->id))->exists();
    }

    /** Stable hash of what the event says (not of what the server decided), so a replay can be told from an id reuse. */
    private function hash(array $e): string
    {
        $canonical = [
            'trip_id' => strtolower((string) $e['trip_id']), 'plan_version' => (int) $e['plan_version'], 'type' => (string) $e['type'],
            'payload' => $e['payload'] ?? [], 'on_behalf_of' => isset($e['on_behalf_of']) ? strtolower((string) $e['on_behalf_of']) : null,
            'client_at' => Carbon::parse((string) $e['client_at'])->utc()->format('Y-m-d\TH:i:s'),
        ];

        return hash('sha256', json_encode($this->sorted($canonical), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION));
    }

    private function sorted(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }
        $value = array_map(fn ($v) => $this->sorted($v), $value);
        if (! array_is_list($value)) {
            ksort($value);
        }

        return $value;
    }
}
