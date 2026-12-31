<?php

namespace App\Domain\Planning\Changes;

use App\Domain\Fleet\Enums\CrewRole;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Planning\Enums\PlanChangeKind;
use App\Domain\Planning\Enums\ShipmentStatus;
use App\Domain\Planning\Enums\TripJobStatus;
use App\Domain\Planning\Enums\TripStatus;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Shipment;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;
use App\Domain\Planning\Models\TripJob;
use App\Domain\Shared\Services\CodeSequence;
use App\Support\BusinessDay;
use App\Support\Language\Language;
use Illuminate\Support\Collection;

/**
 * Applies a controlled change (T-028, FR-017) to an active plan, in place.
 *
 * Unlike a draft save (PlanBuilder), an active plan is not rewritten: trips and shipments keep their
 * ids and codes, and only the parts the change names are touched. The proposal is a set of targeted
 * operations whose allowed fields depend on its kind:
 *
 * - `vehicle`:  trips[] {trip_id, vehicle_id}
 * - `crew`:     trips[] {trip_id, crew[]}
 * - `schedule`: trips[] {trip_id, trip_date, shift, scheduled_depart_at, planned_arrival_at, planned_return_at, stops[]}
 * - `qty`:      shipments[] {shipment_id, planned_qty[]}
 * - `split`:    shipments[], new_shipments[], trips[] {trip_id, shipments[], cancel}, new_trips[]
 * - `other`:    any of the above
 *
 * Every reference is checked against the plan as it is now (a trip of this plan that has not started,
 * a pending shipment of this plan, a request already in the plan, a location of one of its requests);
 * problems are collected and thrown as one ChangeNotApplicable before anything is written. The caller
 * owns the transaction and runs the constraint engine afterwards — this class makes no safety decision.
 */
class PlanChangeApplier
{
    /** Trips that have not started; later states belong to execution (Phase 3) and change through it. */
    public const CHANGEABLE_TRIP_STATUSES = [TripStatus::Planned, TripStatus::Assigned];

    private const SCHEDULE_FIELDS = ['trip_date', 'shift', 'scheduled_depart_at', 'planned_arrival_at', 'planned_return_at', 'stops'];

    /** @var array<string, array{sections: list<string>, trip_fields: list<string>}> */
    private const ALLOWED = [
        'vehicle' => ['sections' => ['trips'], 'trip_fields' => ['vehicle_id']],
        'crew' => ['sections' => ['trips'], 'trip_fields' => ['crew']],
        'schedule' => ['sections' => ['trips'], 'trip_fields' => self::SCHEDULE_FIELDS],
        'qty' => ['sections' => ['shipments'], 'trip_fields' => []],
        'split' => ['sections' => ['shipments', 'new_shipments', 'trips', 'new_trips'], 'trip_fields' => ['shipments', 'cancel']],
        'other' => ['sections' => ['shipments', 'new_shipments', 'trips', 'new_trips'],
            'trip_fields' => ['vehicle_id', 'crew', ...self::SCHEDULE_FIELDS, 'shipments', 'cancel']],
    ];

    /** @var array<string, list<string>> */
    private array $problems = [];

    public function __construct(private readonly CodeSequence $codes) {}

    /**
     * Ids of vehicles and crew the plan uses now or will use after the change (to lock before approval).
     *
     * @param  array<string, mixed>  $proposal
     * @return array{vehicles: list<string>, crew: list<string>}
     */
    public function resources(DistributionPlan $plan, array $proposal): array
    {
        $entries = collect($proposal['trips'] ?? [])->merge($proposal['new_trips'] ?? []);
        $tripIds = $plan->trips()->pluck('id');

        return [
            'vehicles' => $plan->trips()->pluck('vehicle_id')->merge($entries->pluck('vehicle_id'))
                ->filter()->unique()->sort()->values()->all(),
            'crew' => TripCrew::query()->whereIn('trip_id', $tripIds)->pluck('crew_member_id')
                ->merge($entries->pluck('crew')->filter()->flatten(1)->pluck('crew_member_id'))
                ->filter()->unique()->sort()->values()->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $proposal  validated `proposed_change`
     * @return array<string, mixed> audit summary of what changed
     *
     * @throws ChangeNotApplicable
     */
    public function apply(DistributionPlan $plan, PlanChangeKind $kind, array $proposal): array
    {
        $this->problems = [];
        $plan->load(['trips', 'shipments.request.items', 'shipments.request.locations', 'shipments.tripJobs.trip']);

        $this->checkKind($kind, $proposal);
        $context = $this->checkReferences($plan, $proposal);
        if ($this->problems !== []) {
            throw new ChangeNotApplicable($this->problems);
        }

        $before = $this->fingerprint($plan);
        $touched = [];
        $summary = ['shipments' => [], 'new_shipments' => [], 'trips' => [], 'new_trips' => []];
        $newShipmentIds = [];

        foreach ($proposal['shipments'] ?? [] as $line) {
            $shipment = $context['shipments'][$line['shipment_id']];
            $shipment->update(['planned_qty' => $this->qtyLines($line['planned_qty'])]);
            $summary['shipments'][] = $shipment->code;
        }

        foreach ($proposal['new_shipments'] ?? [] as $line) {
            $shipment = Shipment::create([
                'code' => $this->codes->next('SHP'),
                'plan_id' => $plan->id,
                'distribution_request_id' => $line['distribution_request_id'],
                'seq' => (int) Shipment::query()->where('plan_id', $plan->id)
                    ->where('distribution_request_id', $line['distribution_request_id'])->max('seq') + 1,
                'planned_qty' => $this->qtyLines($line['planned_qty']),
                'status' => ShipmentStatus::Pending,
            ]);
            $newShipmentIds[$line['key']] = $shipment->id;
            $summary['new_shipments'][] = $shipment->code;
        }

        foreach ($proposal['trips'] ?? [] as $entry) {
            $trip = $context['trips'][$entry['trip_id']];
            $this->applyToTrip($trip, $entry, $newShipmentIds);
            $touched[] = $trip->id;
            $summary['trips'][] = $trip->code;
        }

        foreach ($proposal['new_trips'] ?? [] as $entry) {
            $trip = Trip::create([
                'code' => $this->codes->next('TRIP'),
                'plan_id' => $plan->id,
                'status' => TripStatus::Assigned,
                'trip_date' => $entry['trip_date'],
                'spk_no' => $this->codes->next('SPK'),
            ]);
            $this->applyToTrip($trip, $entry, $newShipmentIds);
            $touched[] = $trip->id;
            $summary['new_trips'][] = $trip->code;
        }

        $this->checkTimes($touched);
        if ($this->problems === [] && $this->fingerprint($plan) === $before) {
            $this->problem('proposed_change', Language::pick('Perubahan ini tidak mengubah apa pun.', 'The change does not change anything.'));
        }
        if ($this->problems !== []) {
            throw new ChangeNotApplicable($this->problems);
        }

        return array_filter($summary);
    }

    /** @param  array<string, mixed>  $proposal */
    private function checkKind(PlanChangeKind $kind, array $proposal): void
    {
        $allowed = self::ALLOWED[$kind->value];
        $sections = ['shipments', 'new_shipments', 'trips', 'new_trips'];

        $used = array_values(array_filter($sections, fn (string $s) => ! empty($proposal[$s])));
        if ($used === []) {
            $this->problem('proposed_change', Language::pick('Perubahan ini tidak mengubah apa pun.', 'The change does not change anything.'));
        }
        foreach (array_diff($used, $allowed['sections']) as $section) {
            $this->problem($section, Language::pick('Perubahan jenis '.Language::term($kind->value).' tidak boleh memuat '.Language::term($section).'.', 'A '.Language::term($kind->value).' change may not contain '.Language::term($section).'.'));
        }

        foreach ($proposal['trips'] ?? [] as $t => $entry) {
            $fields = array_keys(array_diff_key($entry, ['trip_id' => true]));
            if ($fields === []) {
                $this->problem("trips.{$t}", Language::pick('Pilih minimal satu hal yang diubah pada perjalanan.', 'Choose at least one thing to change on the trip.'));
            }
            foreach (array_diff($fields, $allowed['trip_fields']) as $field) {
                $this->problem("trips.{$t}.{$field}", Language::pick('Perubahan jenis '.Language::term($kind->value).' tidak boleh mengubah '.Language::term($field).'.', 'A '.Language::term($kind->value).' change may not set the '.Language::term($field).'.'));
            }
            if (! empty($entry['cancel']) && count($fields) > 1) {
                $this->problem("trips.{$t}.cancel", Language::pick('Perjalanan yang dibatalkan tidak menerima perubahan lain; pindahkan kirimannya lewat perjalanan penerima.', 'A cancelled trip takes no other changes; move its shipments with the receiving trip.'));
            }
        }
    }

    /**
     * @param  array<string, mixed>  $proposal
     * @return array{trips: array<string, Trip>, shipments: array<string, Shipment>}
     */
    private function checkReferences(DistributionPlan $plan, array $proposal): array
    {
        $trips = $plan->trips->keyBy('id');
        $shipments = $plan->shipments->keyBy('id');
        $live = $shipments->reject(fn (Shipment $s) => $s->status === ShipmentStatus::Cancelled);
        $requests = $live->pluck('request')->keyBy('id');
        $locationIds = $requests->flatMap(fn ($r) => $r->locations->pluck('id'))->all();
        $newKeys = collect($proposal['new_shipments'] ?? [])->pluck('key')->all();

        foreach ($proposal['trips'] ?? [] as $t => $entry) {
            $trip = $trips->get($entry['trip_id']);
            if ($trip === null) {
                $this->problem("trips.{$t}.trip_id", Language::pick('Perjalanan ini bukan bagian dari rencana.', 'This trip is not part of the plan.'));
            } elseif (! in_array($trip->status, self::CHANGEABLE_TRIP_STATUSES, true)) {
                $this->problem("trips.{$t}.trip_id", Language::pick("Perjalanan {$trip->code} berstatus ".Language::term($trip->status->value).'; hanya perjalanan yang belum dimulai yang dapat diubah.', "Trip {$trip->code} is ".Language::term($trip->status->value).'; only trips that have not started can be changed.'));
            }
            $this->checkTripRefs("trips.{$t}", $entry, $live, $newKeys, $locationIds);
            if ($trip !== null && (array_key_exists('shipments', $entry) || ! empty($entry['cancel']))) {
                $this->checkDroppedJobs("trips.{$t}.shipments", $trip, empty($entry['cancel']) ? $entry['shipments'] : [], $shipments);
            }
        }
        foreach ($proposal['new_trips'] ?? [] as $t => $entry) {
            $this->checkTripRefs("new_trips.{$t}", $entry, $live, $newKeys, $locationIds);
        }

        foreach ($proposal['shipments'] ?? [] as $i => $line) {
            $shipment = $shipments->get($line['shipment_id']);
            if ($shipment === null) {
                $this->problem("shipments.{$i}.shipment_id", Language::pick('Kiriman ini bukan bagian dari rencana.', 'This shipment is not part of the plan.'));

                continue;
            }
            if ($shipment->status !== ShipmentStatus::Pending) {
                $this->problem("shipments.{$i}.shipment_id", Language::pick("Kiriman {$shipment->code} berstatus ".Language::term($shipment->status->value).'; hanya kiriman yang masih menunggu yang dapat diubah.', "Shipment {$shipment->code} is ".Language::term($shipment->status->value).'; only pending shipments can be changed.'));
            }
            $this->checkLines("shipments.{$i}", $line['planned_qty'], $shipment->request->items->pluck('id')->all());
        }

        foreach ($proposal['new_shipments'] ?? [] as $i => $line) {
            $request = $requests->get($line['distribution_request_id']);
            if ($request === null) {
                $this->problem("new_shipments.{$i}.distribution_request_id", Language::pick('Kiriman baru hanya boleh membawa permintaan yang sudah ada di rencana ini.', 'A new shipment can only carry a request already in this plan.'));

                continue;
            }
            $this->checkLines("new_shipments.{$i}", $line['planned_qty'], $request->items->pluck('id')->all());
        }

        return ['trips' => $trips->all(), 'shipments' => $shipments->all()];
    }

    /**
     * @param  array<string, mixed>  $entry
     * @param  Collection<string, Shipment>  $live
     * @param  list<string>  $newKeys
     * @param  list<string>  $locationIds
     */
    private function checkTripRefs(string $path, array $entry, Collection $live, array $newKeys, array $locationIds): void
    {
        foreach ($entry['shipments'] ?? [] as $k => $ref) {
            if (in_array($ref, $newKeys, true)) {
                continue;
            }
            $shipment = $live->get($ref);
            if ($shipment === null) {
                $this->problem("{$path}.shipments.{$k}", Language::pick('Kiriman tidak dikenal: pilih kiriman yang masih aktif di rencana ini atau kiriman baru.', 'Unknown shipment: choose a live shipment of this plan or a new shipment.'));
            } else {
                $this->checkMovable("{$path}.shipments.{$k}", $shipment);
            }
        }
        $crewIds = collect($entry['crew'] ?? [])->pluck('crew_member_id');
        if ($crewIds->duplicates()->isNotEmpty()) {
            $this->problem("{$path}.crew", Language::pick('Setiap anggota kru hanya boleh sekali per perjalanan.', 'Each crew member may appear once per trip.'));
        }
        foreach ($entry['stops'] ?? [] as $s => $stop) {
            $locationId = $stop['request_location_id'] ?? null;
            if ($locationId !== null && ! in_array($locationId, $locationIds, true)) {
                $this->problem("{$path}.stops.{$s}.request_location_id", Language::pick('Lokasi titik harus milik permintaan di rencana ini.', 'The stop location must belong to a request in this plan.'));
            }
        }
    }

    /**
     * A shipment may only be put on (or taken off) a trip while nothing has happened to it: it is
     * pending and every job it has is on a trip that has not started (or was cancelled).
     */
    private function checkMovable(string $path, Shipment $shipment): void
    {
        if ($shipment->status !== ShipmentStatus::Pending) {
            $this->problem($path, Language::pick("Kiriman {$shipment->code} berstatus ".Language::term($shipment->status->value).'; hanya kiriman yang masih menunggu yang dapat dipindahkan.', "Shipment {$shipment->code} is ".Language::term($shipment->status->value).'; only pending shipments can be moved.'));

            return;
        }
        $started = $shipment->tripJobs->filter(fn (TripJob $job) => $job->trip
            && ! in_array($job->trip->status, [...self::CHANGEABLE_TRIP_STATUSES, TripStatus::Cancelled], true));
        if ($started->isNotEmpty()) {
            $this->problem($path, Language::pick("Kiriman {$shipment->code} ada di perjalanan {$started->first()->trip->code} yang sudah dimulai atau ditutup.", "Shipment {$shipment->code} is on trip {$started->first()->trip->code}, which has already started or closed."));
        }
    }

    /**
     * Jobs a trip entry drops must belong to shipments that can still move.
     *
     * @param  list<string>  $refs
     * @param  Collection<string, Shipment>  $shipments
     */
    private function checkDroppedJobs(string $path, Trip $trip, array $refs, Collection $shipments): void
    {
        // Compared in PHP: refs may hold new_shipments keys, which are not uuids (PostgreSQL rejects them in a uuid IN list).
        $dropped = TripJob::query()->where('trip_id', $trip->id)->pluck('shipment_id')
            ->reject(fn (string $shipmentId) => in_array($shipmentId, $refs, true));
        foreach ($dropped as $shipmentId) {
            $shipment = $shipments->get($shipmentId);
            if ($shipment !== null && $shipment->status !== ShipmentStatus::Pending) {
                $this->problem($path, Language::pick("Kiriman {$shipment->code} berstatus ".Language::term($shipment->status->value)." dan tidak dapat dikeluarkan dari perjalanan {$trip->code}.", "Shipment {$shipment->code} is ".Language::term($shipment->status->value)."; it cannot be taken off trip {$trip->code}."));
            }
        }
    }

    /**
     * @param  list<array{request_item_id: string, qty: mixed}>  $lines
     * @param  list<string>  $itemIds
     */
    private function checkLines(string $path, array $lines, array $itemIds): void
    {
        $seen = [];
        foreach ($lines as $j => $line) {
            if (! in_array($line['request_item_id'], $itemIds, true)) {
                $this->problem("{$path}.planned_qty.{$j}.request_item_id", Language::pick('Baris ini bukan milik permintaan kiriman tersebut.', "This line does not belong to the shipment's request."));
            } elseif (isset($seen[$line['request_item_id']])) {
                $this->problem("{$path}.planned_qty.{$j}.request_item_id", Language::pick('Setiap baris permintaan hanya boleh sekali per kiriman.', 'Each request line may appear once per shipment.'));
            }
            $seen[$line['request_item_id']] = true;
        }
    }

    /**
     * @param  array<string, mixed>  $entry
     * @param  array<string, string>  $newShipmentIds  new_shipments key => id
     */
    private function applyToTrip(Trip $trip, array $entry, array $newShipmentIds): void
    {
        if (! empty($entry['cancel'])) {
            $trip->update(['status' => TripStatus::Cancelled]);
            $trip->jobs()->update(['status' => TripJobStatus::Cancelled]);

            return;
        }

        $fields = array_intersect_key($entry, array_flip(['vehicle_id', 'trip_date', 'shift', 'scheduled_depart_at', 'planned_arrival_at', 'planned_return_at']));
        if ($fields !== []) {
            $trip->update($fields);
        }

        if (array_key_exists('crew', $entry)) {
            $trip->crew()->delete();
            foreach ($entry['crew'] as $member) {
                $trip->crew()->create(['crew_member_id' => $member['crew_member_id'], 'role' => $member['role']]);
            }
            $driverMemberId = collect($entry['crew'])->firstWhere('role', CrewRole::Driver->value)['crew_member_id'] ?? null;
            $trip->update(['driver_id' => $driverMemberId ? CrewMember::query()->whereKey($driverMemberId)->value('user_id') : null]);
        }

        if (array_key_exists('stops', $entry)) {
            $trip->stops()->delete();
            foreach (array_values($entry['stops']) as $i => $stop) {
                $trip->stops()->create([
                    'seq' => $i + 1,
                    'role' => $stop['role'],
                    'label' => $stop['label'],
                    'request_location_id' => $stop['request_location_id'] ?? null,
                    'planned_arrival_at' => $stop['planned_arrival_at'] ?? null,
                ]);
            }
        }

        if (array_key_exists('shipments', $entry)) {
            $this->syncJobs($trip, $entry['shipments'], $newShipmentIds);
        }
    }

    /**
     * The trip carries exactly these shipments in this order. Jobs that stay keep their id; jobs no
     * longer listed are removed (they have not started — the trip is planned or assigned).
     *
     * @param  list<string>  $refs  shipment ids or new_shipments keys
     * @param  array<string, string>  $newShipmentIds
     */
    private function syncJobs(Trip $trip, array $refs, array $newShipmentIds): void
    {
        $shipmentIds = array_map(fn (string $ref) => $newShipmentIds[$ref] ?? $ref, array_values($refs));
        $existing = TripJob::query()->where('trip_id', $trip->id)->get()->keyBy('shipment_id');

        TripJob::query()->where('trip_id', $trip->id)->whereNotIn('shipment_id', $shipmentIds)->delete();

        foreach ($shipmentIds as $i => $shipmentId) {
            if ($job = $existing->get($shipmentId)) {
                $job->update(['seq' => $i + 1]);

                continue;
            }
            TripJob::create([
                'trip_id' => $trip->id,
                'shipment_id' => $shipmentId,
                'distribution_request_id' => Shipment::query()->whereKey($shipmentId)->value('distribution_request_id'),
                'seq' => $i + 1,
            ]);
        }
    }

    /**
     * Times of the trips the change touched stay in order and on the trip date (the request only
     * checked fields it carried together).
     *
     * @param  list<string>  $tripIds
     */
    private function checkTimes(array $tripIds): void
    {
        $trips = Trip::query()->whereIn('id', $tripIds)->whereIn('status', self::CHANGEABLE_TRIP_STATUSES)->get();

        foreach ($trips as $trip) {
            if ($trip->scheduled_depart_at && BusinessDay::dateOf($trip->scheduled_depart_at) !== $trip->trip_date->toDateString()) {
                $this->problem('trips', Language::pick("Perjalanan {$trip->code}: keberangkatan harus pada tanggal perjalanan {$trip->trip_date->format('d-m-Y')}.", "Trip {$trip->code}: departure must be on the trip date {$trip->trip_date->format('d-m-Y')}."));
            }

            $depart = $trip->scheduled_depart_at;
            $arrive = $trip->planned_arrival_at;
            $return = $trip->planned_return_at;

            if (($depart && $arrive && $arrive->lt($depart)) || ($return && (($arrive && $return->lt($arrive)) || ($depart && $return->lt($depart))))) {
                $this->problem('trips', Language::pick("Perjalanan {$trip->code}: jam berangkat, tiba dan kembali harus berurutan.", "Trip {$trip->code}: departure, arrival and return must be in order."));
            }
        }
    }

    /**
     * What a change can alter, read fresh from the database (to refuse changes that change nothing).
     *
     * @return array<string, mixed>
     */
    private function fingerprint(DistributionPlan $plan): array
    {
        $trips = Trip::query()->where('plan_id', $plan->id)->with(['crew', 'stops', 'jobs'])->orderBy('code')->get();
        $shipments = Shipment::query()->where('plan_id', $plan->id)->orderBy('code')->get();

        return [
            'trips' => $trips->map(fn (Trip $t) => [
                $t->code, $t->status->value, $t->vehicle_id, $t->trip_date->toDateString(), $t->shift,
                $t->scheduled_depart_at?->toIso8601String(), $t->planned_arrival_at?->toIso8601String(), $t->planned_return_at?->toIso8601String(),
                $t->crew->map(fn (TripCrew $c) => $c->crew_member_id.':'.$c->role->value)->sort()->values()->all(),
                $t->stops->map(fn ($st) => [$st->role->value, $st->label, $st->request_location_id, $st->planned_arrival_at?->toIso8601String()])->all(),
                $t->jobs->map(fn (TripJob $j) => $j->shipment_id.':'.$j->status->value)->all(),
            ])->all(),
            'shipments' => $shipments->map(fn (Shipment $s) => [$s->code, $s->status->value,
                collect($s->planned_qty)->map(fn ($l) => $l['request_item_id'].':'.(float) $l['qty'])->sort()->values()->all()])->all(),
        ];
    }

    /**
     * @param  list<array{request_item_id: string, qty: mixed}>  $lines
     * @return list<array{request_item_id: string, qty: float}>
     */
    private function qtyLines(array $lines): array
    {
        return array_map(fn (array $l) => ['request_item_id' => $l['request_item_id'], 'qty' => (float) $l['qty']], array_values($lines));
    }

    private function problem(string $path, string $message): void
    {
        $this->problems[$path][] = $message;
    }
}
