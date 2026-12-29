<?php

namespace App\Domain\Readiness\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Planning\Enums\TripStatus;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;
use App\Domain\Readiness\Models\TripCheckIn;
use App\Models\User;
use App\Support\Errors\ApiProblem;
use App\Support\Language\Language;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Crew check-in for a trip (FR-025a). Who may record whom:
 *  - a crew member with an account checks in themselves (field app, `field:checkin`);
 *  - the trip's driver checks in an external helper (no account) on the same trip, `on_behalf` true;
 *  - a Supervisor records on behalf of anyone on the trip (`readiness:record-on-behalf`), `on_behalf` true.
 * A second check-in is a no-op that returns the first record.
 */
class CheckInService
{
    /** @return array{checkIn: TripCheckIn, created: bool} */
    public function checkIn(Trip $trip, CrewMember $member, User $actor, ?Carbon $clientAt = null, ?string $fieldEventId = null): array
    {
        return DB::transaction(function () use ($trip, $member, $actor, $clientAt, $fieldEventId) {
            $locked = Trip::query()->lockForUpdate()->findOrFail($trip->id);
            $current = $actor->fresh();
            if ($current === null || ! $current->is_active) {
                throw ApiProblem::of('FORBIDDEN');
            }
            if (in_array($locked->status, [TripStatus::Cancelled, TripStatus::Closed, TripStatus::Completed, TripStatus::Returned], true)
                || $locked->actual_depart_at !== null) {
                throw ApiProblem::of('TRIP_STATE_INVALID', ['status' => $locked->status->value]);
            }
            if (! TripCrew::query()->where('trip_id', $locked->id)->where('crew_member_id', $member->id)->exists()) {
                throw ValidationException::withMessages(['crew_member_id' => Language::pick('Anggota kru ini tidak ditugaskan pada perjalanan ini.', 'This crew member is not assigned to this trip.')]);
            }

            $own = $member->user_id !== null && $member->user_id === $current->id;
            $driverForExternal = $member->user_id === null && $locked->driver_id !== null && $locked->driver_id === $current->id;
            $supervisor = $current->hasPermission('readiness:record-on-behalf');
            if (! $own && ! $driverForExternal && ! $supervisor) {
                throw ApiProblem::of('FORBIDDEN');
            }

            $existing = TripCheckIn::query()->where('trip_id', $locked->id)->where('crew_member_id', $member->id)->first();
            if ($existing !== null) {
                return ['checkIn' => $existing, 'created' => false];
            }

            $checkIn = new TripCheckIn(['trip_id' => $locked->id, 'crew_member_id' => $member->id, 'client_at' => $clientAt]);
            $checkIn->forceFill(['recorded_by' => $current->id, 'on_behalf' => ! $own, 'received_at' => now(), 'field_event_id' => $fieldEventId]);
            try {
                DB::transaction(fn () => $checkIn->save()); // savepoint: a lost race must not poison the outer transaction on PostgreSQL
            } catch (UniqueConstraintViolationException) {
                return ['checkIn' => TripCheckIn::query()->where('trip_id', $locked->id)->where('crew_member_id', $member->id)->firstOrFail(), 'created' => false];
            }

            AuditLogger::record('readiness.checked_in', $checkIn, null, [
                'trip' => $locked->code, 'crew_member_id' => $member->id, 'on_behalf' => ! $own,
            ], $current->id);

            return ['checkIn' => $checkIn, 'created' => true];
        });
    }
}
