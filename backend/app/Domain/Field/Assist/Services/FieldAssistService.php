<?php

namespace App\Domain\Field\Assist\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Field\Events\Services\FieldEventProcessor;
use App\Domain\Field\Models\FieldAssistSession;
use App\Domain\Field\Models\FieldDevice;
use App\Domain\Field\Models\FieldEvent;
use App\Domain\Field\Models\FieldEventDiscard;
use App\Domain\Field\Reviews\Services\FieldReviewNotifier;
use App\Domain\Identity\Auth\TokenIssuer;
use App\Domain\Identity\Models\Role;
use App\Domain\Planning\Audit\PlanEditorTrail;
use App\Domain\Planning\Enums\TripStatus;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Trip;
use App\Models\User;
use App\Support\BusinessDay;
use App\Support\Errors\ApiProblem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\NewAccessToken;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Supervisor-assisted shared-phone flow (SECURITY-PLAN 4.6, ADR-0006 D10, SR-45, PC-10).
 *
 * The events stay the driver's (stored under the driver, never edited); the Supervisor is recorded as the uploader
 * through the session row. Every refusal is a server rule; the app only mirrors them.
 */
class FieldAssistService
{
    public const ABILITY = 'field-assist';

    public const MAX_SESSIONS_PER_DEVICE_PER_DAY = 3;

    /** Token name = "assist:" + session id: the link from a token to its session (the table has no token column). */
    public const TOKEN_PREFIX = 'assist:';

    /** Trip states that cannot be in a phone's queue any more (nothing left to record). */
    private const OUT_OF_QUEUE = [TripStatus::Draft, TripStatus::Planned, TripStatus::Cancelled, TripStatus::Closed];

    public function __construct(private readonly FieldEventProcessor $processor, private readonly FieldReviewNotifier $notifier) {}

    /**
     * Conditions 1, 2, 3 and 5 of SP 4.6 at issue time. The supervisor's own password was checked by the caller.
     *
     * @return array{0: FieldAssistSession, 1: NewAccessToken}
     */
    public function issue(User $supervisor, string $deviceId, string $previousUserId): array
    {
        if (! $supervisor->is_active || ! $supervisor->hasPermission('field:assist')) {
            throw ApiProblem::of('FORBIDDEN');
        }
        if ($supervisor->must_change_password) {
            throw ApiProblem::of('PASSWORD_CHANGE_REQUIRED');
        }
        $deviceId = strtolower($deviceId);
        $previousUserId = strtolower($previousUserId);

        return DB::transaction(function () use ($supervisor, $deviceId, $previousUserId): array {
            if (DB::getDriverName() === 'pgsql') { // the daily limit is a count: serialise per device so two requests cannot both pass it
                DB::select('select pg_advisory_xact_lock(hashtext(?))', ['field-assist:'.$deviceId]);
            }
            $driver = User::query()->whereKey($previousUserId)->first();
            $known = $driver !== null && $driver->id !== $supervisor->id && FieldDevice::query()->where('user_id', $driver->id)->where('device_id', $deviceId)->exists();
            if (! $known || ! $driver->hasAnyRole(Role::FIELD)) {
                throw ApiProblem::of('NOT_FOUND');
            }
            if (FieldDevice::query()->where('device_id', $deviceId)->whereNotNull('revoked_at')->exists()) {
                throw ApiProblem::of('DEVICE_REVOKED');
            }
            $today = BusinessDay::start(BusinessDay::today());
            $count = FieldAssistSession::query()->where('device_id', $deviceId)->where('issued_at', '>=', $today)->count();
            if ($count >= self::MAX_SESSIONS_PER_DEVICE_PER_DAY) {
                AuditLogger::record('field.assist_refused', $driver, null, ['reason' => 'ASSIST_LIMIT_REACHED', 'deviceId' => $deviceId], $supervisor->id);
                throw ApiProblem::of('ASSIST_LIMIT_REACHED');
            }
            $this->assertNotPlanBuilder($supervisor, $this->queueTripIds($driver), $driver, $deviceId);

            $issuedAt = now()->startOfSecond();
            $session = new FieldAssistSession;
            $session->forceFill([
                'device_id' => $deviceId, 'supervisor_user_id' => $supervisor->id, 'driver_user_id' => $driver->id,
                'issued_at' => $issuedAt, 'expires_at' => $issuedAt->copy()->addMinutes(FieldAssistSession::MAX_MINUTES),
            ])->save();
            PersonalAccessToken::query()->where('tokenable_type', $supervisor->getMorphClass())->where('tokenable_id', $supervisor->getKey())
                ->where('device_id', $deviceId)->delete(); // one token per user and device (unique index): a new assist replaces the Supervisor's earlier one on this phone
            $token = TokenIssuer::issueWithAbilities($supervisor, self::TOKEN_PREFIX.$session->id, [self::ABILITY], $session->expires_at);
            $token->accessToken->forceFill(['device_id' => $deviceId])->save();
            AuditLogger::record('field.assist_issued', $session, null, [
                'deviceId' => $deviceId, 'previousUserId' => $driver->id, 'supervisorId' => $supervisor->id, 'expiresAt' => $session->expires_at->toIso8601String(),
            ], $supervisor->id);

            return [$session, $token];
        });
    }

    /**
     * Upload the previous user's queue: events (stored under the driver with the assist marker, gate rules unchanged) and
     * discard notices. SOD_ASSIST_OWN_PLAN is re-checked here because only now the queue is known.
     *
     * @param  list<array<string, mixed>>  $events
     * @param  list<array<string, mixed>>  $discards
     * @return array{results: list<array<string, mixed>>, discards: list<array<string, string>>}
     */
    public function uploadQueue(FieldAssistSession $session, PersonalAccessToken $token, Carbon $sentAt, array $events, array $discards): array
    {
        $driver = $session->driver()->firstOrFail();
        $supervisor = $session->supervisor()->firstOrFail();
        $tripIds = collect([...array_column($events, 'trip_id'), ...array_column($discards, 'trip_id')])->map(fn ($id) => strtolower((string) $id))->unique()->values()->all();
        $this->assertNotPlanBuilder($supervisor, $tripIds, $driver, $session->device_id);

        $results = $this->processor->processBatch($driver, null, $sentAt, $events, $session);
        $discardResults = $discards === [] ? [] : $this->processor->recordDiscards($driver, $discards, $session);
        $stored = collect($results)->where('status', 'accepted')->count();
        AuditLogger::record('field.assist_uploaded', $session, null, [
            'events' => count($events), 'accepted' => $stored, 'discards' => count($discards), 'previousUserId' => $driver->id,
        ], $supervisor->id);

        return ['results' => $results, 'discards' => $discardResults];
    }

    /**
     * The phone may wipe only when the server holds a result (event row of any status, or discard notice) for every queued id.
     *
     * @param  list<string>  $clientEventIds
     */
    public function confirmWipe(FieldAssistSession $session, PersonalAccessToken $token, array $clientEventIds): void
    {
        $ids = array_values(array_unique(array_map('strtolower', $clientEventIds)));
        $driver = $session->driver()->firstOrFail();
        $supervisor = $session->supervisor()->firstOrFail();

        DB::transaction(function () use ($session, $token, $ids, $driver, $supervisor, $clientEventIds): void {
            $events = $ids === [] ? collect() : FieldEvent::query()->where('user_id', $driver->id)->whereIn('client_event_id', $ids)->get(['client_event_id', 'type', 'status']);
            $discards = $ids === [] ? collect() : FieldEventDiscard::query()->where('user_id', $driver->id)->whereIn('client_event_id', $ids)->get(['client_event_id', 'event_type']);
            $held = $events->pluck('client_event_id')->merge($discards->pluck('client_event_id'))->unique();
            $missing = array_values(array_diff($ids, $held->all()));
            if ($missing !== []) {
                throw ApiProblem::of('CONFLICT', details: array_map(
                    fn (string $id) => ['field' => 'client_event_ids', 'issue' => 'NO_RESULT', 'message' => 'Server belum memiliki hasil untuk kejadian '.$id.'.'],
                    array_slice($missing, 0, 20),
                ));
            }
            $session->forceFill(['ended_at' => now()])->save();
            PersonalAccessToken::query()->whereKey($token->id)->delete();

            $types = $events->pluck('type')->merge($discards->pluck('event_type'))->unique()->sort()->values()->all();
            $risky = $events->contains(fn ($e) => $e->status !== FieldEvent::STATUS_ACCEPTED || in_array($e->type, ['trip.start', 'trip.finish'], true)) || $discards->isNotEmpty();
            $data = [
                'deviceId' => $session->device_id, 'previousUserId' => $driver->id, 'supervisorId' => $supervisor->id,
                'count' => count($clientEventIds), 'types' => $types,
            ];
            AuditLogger::record('field.queue_wiped_by_assist', $session, null, $data, $supervisor->id);
            if ($risky) {
                $this->notifier->notifyManagers('field.queue_wiped_with_exceptions', $data + ['driverName' => $driver->name, 'supervisorName' => $supervisor->name]);
            }
        });
    }

    /** SOD-13 (SP 4.6 c4): the assisting user created, edited or submitted no plan of a trip in the queue. */
    private function assertNotPlanBuilder(User $supervisor, array $tripIds, User $driver, string $deviceId): void
    {
        if ($tripIds === []) {
            return;
        }
        $planIds = Trip::query()->whereIn('id', $tripIds)->pluck('plan_id')->unique()->values()->all();
        $plans = DistributionPlan::query()->whereIn('id', $planIds)->get();
        foreach ($plans as $plan) {
            if (in_array($supervisor->id, [$plan->created_by, $plan->submitted_by], true) || PlanEditorTrail::isEditor($plan, $supervisor->id)) {
                AuditLogger::record('field.assist_refused', $driver, null, ['reason' => 'SOD_ASSIST_OWN_PLAN', 'deviceId' => $deviceId], $supervisor->id);
                throw ApiProblem::of('SOD_ASSIST_OWN_PLAN');
            }
        }
    }

    /** The phone's likely queue at issue time: the previous user's trips that can still hold unsent events. @return list<string> */
    private function queueTripIds(User $driver): array
    {
        return Trip::query()
            ->whereNotIn('status', array_map(fn (TripStatus $s) => $s->value, self::OUT_OF_QUEUE))
            ->where(fn ($q) => $q->where('driver_id', $driver->id)
                ->orWhereIn('id', DB::table('trip_crew')->join('crew_members', 'crew_members.id', '=', 'trip_crew.crew_member_id')
                    ->where('crew_members.user_id', $driver->id)->select('trip_crew.trip_id')))
            ->pluck('id')->all();
    }
}
