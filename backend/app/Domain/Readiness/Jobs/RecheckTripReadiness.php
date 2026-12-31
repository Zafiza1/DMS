<?php

namespace App\Domain\Readiness\Jobs;

use App\Domain\Fleet\Models\TripReadinessWarning;
use App\Domain\Fleet\Vehicles\Services\VehicleNotifier;
use App\Domain\Planning\Constraints\ConstraintViolation;
use App\Domain\Planning\Constraints\EligibilityRules;
use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Enums\TripStatus;
use App\Domain\Planning\Models\Trip;
use App\Domain\Readiness\Services\StartGate;
use App\Support\BusinessDay;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\DB;

/**
 * Daily re-check of approved plans (FR-025b, UF-19, SYSTEM-FLOW 7.2): a document can expire, a leave can be entered
 * or a block opened after a plan was approved. For every not-started trip of an active plan dated today or later the
 * same eligibility rules as validate/submit/approve run; each error becomes ONE open `trip_readiness_warnings` row per
 * trip, resource, code and document (`uq_trw_open`), however many days the job runs. An open row whose cause is gone
 * (document renewed, leave removed, block cleared, trip started or cancelled) is resolved. Newly raised warnings are
 * sent to every active Manager in one in-app notification (`readiness.warnings_raised`; no e-mail, out of scope).
 *
 * Scheduled daily at `app_settings.daily_recheck_time` (routes/console.php).
 */
class RecheckTripReadiness implements ShouldQueue
{
    use Dispatchable;

    public const NOTIFICATION_EVENT = 'readiness.warnings_raised';

    private const RECHECKED_TRIP_STATUSES = [TripStatus::Planned, TripStatus::Assigned, TripStatus::Ready];

    /** @return array{raised: int, resolved: int, trips: int} */
    public function handle(EligibilityRules $eligibility, VehicleNotifier $notifier): array
    {
        $trips = Trip::query()
            ->with(['vehicle', 'crew.member'])
            ->whereHas('plan', fn ($q) => $q->where('status', PlanStatus::Active->value))
            ->whereIn('status', array_map(fn (TripStatus $s) => $s->value, self::RECHECKED_TRIP_STATUSES))
            ->whereDate('trip_date', '>=', BusinessDay::today()->toDateString())
            ->orderBy('trip_date')->orderBy('code')
            ->get();

        $raised = [];
        $resolved = 0;
        foreach ($trips as $trip) {
            [$new, $closed] = DB::transaction(fn () => $this->syncTrip($trip, $eligibility));
            array_push($raised, ...$new);
            $resolved += $closed;
        }

        // Rows of trips that left the re-check scope (started, cancelled, plan superseded, past) no longer warn anyone.
        // The checklist `not_ready` flag (T-067) is cleared by a Supervisor only: this job never resolves it.
        $resolved += TripReadinessWarning::query()->whereNull('resolved_at')->where('code', '!=', StartGate::WARNING_NONCRITICAL)
            ->whereNotIn('trip_id', $trips->pluck('id'))->update(['resolved_at' => now()]);

        if ($raised !== []) {
            $notifier->notifyManagers(self::NOTIFICATION_EVENT, ['count' => count($raised), 'warnings' => array_slice($raised, 0, 50)]);
        }

        return ['raised' => count($raised), 'resolved' => $resolved, 'trips' => $trips->count()];
    }

    /** @return array{0: list<array<string, mixed>>, 1: int} newly raised warnings (notification payload) and resolved count */
    private function syncTrip(Trip $trip, EligibilityRules $eligibility): array
    {
        $causes = [];
        foreach ($eligibility->check($trip)->filter->isError() as $violation) {
            /** @var ConstraintViolation $violation */
            $c = $violation->context;
            $causes[$this->key($c['resource_id'], $violation->code, $c['document'])] = $c + ['code' => $violation->code];
        }

        $open = TripReadinessWarning::query()->where('trip_id', $trip->id)->whereNull('resolved_at')->where('code', '!=', StartGate::WARNING_NONCRITICAL)->get()
            ->keyBy(fn (TripReadinessWarning $w) => $this->key($w->resource_id, $w->code, $w->document));

        $raised = [];
        foreach ($causes as $key => $c) {
            if ($open->has($key)) {
                continue; // already warned: de-duplicated per trip and cause
            }
            TripReadinessWarning::create([
                'trip_id' => $trip->id,
                'resource_type' => $c['resource_type'],
                'resource_id' => $c['resource_id'],
                'code' => $c['code'],
                'document' => $c['document'],
                'expires_on' => $c['expires_on'] ?? null,
                'raised_at' => now(),
            ]);
            $raised[] = ['trip_id' => $trip->id, 'trip_code' => $trip->code, 'trip_date' => $trip->trip_date->toDateString(),
                'code' => $c['code'], 'document' => $c['document'], 'resource_type' => $c['resource_type'], 'resource_id' => $c['resource_id']];
        }

        $fixed = $open->reject(fn ($w, $key) => isset($causes[$key]));
        if ($fixed->isNotEmpty()) {
            TripReadinessWarning::query()->whereIn('id', $fixed->pluck('id'))->update(['resolved_at' => now()]);
        }

        return [$raised, $fixed->count()];
    }

    private function key(string $resourceId, string $code, string $document): string
    {
        return $resourceId.'|'.$code.'|'.$document;
    }
}
