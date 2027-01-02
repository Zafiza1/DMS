<?php

namespace App\Domain\Requests\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Field\Models\FieldUpload;
use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Enums\ShipmentStatus;
use App\Domain\Planning\Enums\TripJobStatus;
use App\Domain\Planning\Enums\TripStatus;
use App\Domain\Planning\Models\Shipment;
use App\Domain\Planning\Models\TripJob;
use App\Domain\Requests\Enums\RequestStatus;
use App\Domain\Requests\Exceptions\RequestProblem;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestItem;
use App\Models\User;
use App\Support\BusinessDay;
use App\Support\Language\Language;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The last step of a request: the office compares what the driver reported with what was asked, corrects it, and closes
 * the request. Goods that did not arrive go on in a follow-up request (ready to plan) or are dropped with a reason.
 */
class RequestClosing
{
    private const EPSILON = 0.0005;

    private const CARGO = ['cargo_weight_kg' => 2, 'cargo_volume_m3' => 3, 'cargo_area_m2' => 2];

    public function __construct(private readonly RequestService $requests) {}

    /** @return array<string, mixed> what was delivered so far, per line and per trip */
    public function summary(DistributionRequest $request, bool $withEvidence = false): array
    {
        $jobs = $this->jobs($request);
        $shipments = $jobs->pluck('shipment')->filter()->unique('id');
        $evidence = FieldUpload::query()->whereIn('trip_id', $jobs->pluck('trip_id')->unique())->whereNotNull('attached_event_id')
            ->orderBy('created_at')->get(['id', 'trip_id', 'kind'])->groupBy('trip_id');
        $origin = $request->follow_up_of_id ?? $request->id;

        return [
            'items' => $request->items->map(fn (RequestItem $item) => [
                'id' => $item->id,
                'lineNo' => $item->line_no,
                'description' => $item->description,
                'uom' => $item->uom,
                'qty' => $item->qty === null ? null : (float) $item->qty,
                'reportedQty' => $this->reported($item, $shipments),
            ])->values()->all(),
            'trips' => $jobs->unique('trip_id')->map(fn (TripJob $job) => [
                'id' => $job->trip_id,
                'code' => $job->trip->code,
                'date' => $job->trip->trip_date?->toDateString(),
                'vehicle' => $job->trip->vehicle?->plate_no,
                'departedAt' => $job->trip->actual_depart_at?->toIso8601String(),
                'completedAt' => $job->completed_at?->toIso8601String(),
                'result' => $job->completed_at === null ? null : $job->status->value,
                'note' => $job->result_note,
                'evidence' => $withEvidence ? $evidence->get($job->trip_id, collect())->map(fn (FieldUpload $u) => ['id' => $u->id, 'kind' => $u->kind])->values()->all() : [],
            ])->values()->all(),
            'followUpOf' => $request->follow_up_of_id === null ? null : $this->brief($request->followUpOf),
            'followUps' => DistributionRequest::query()->where('follow_up_of_id', $origin)->whereKeyNot($request->id)
                ->orderBy('code')->get()->map($this->brief(...))->all(),
        ];
    }

    /** @param  array{items: list<array{request_item_id: string, delivered_qty: int|float|string}>, remaining?: ?string, needed_by?: ?string, note?: ?string}  $data */
    public function close(DistributionRequest $request, User $actor, array $data): DistributionRequest
    {
        return DB::transaction(function () use ($request, $actor, $data) {
            $locked = DistributionRequest::query()->lockForUpdate()->findOrFail($request->id);
            if ($locked->status !== RequestStatus::Reconciliation) {
                throw RequestProblem::stateInvalid($locked->status);
            }
            $locked->load(['items', 'locations']);
            $jobs = $this->jobs($locked);
            $delivered = $this->deliveredQuantities($locked, $data['items']);
            $left = $this->left($locked, $delivered, $jobs);
            $remaining = $left === [] ? null : ($data['remaining'] ?? null);
            $note = trim((string) ($data['note'] ?? ''));
            $this->assertExplained($left, $remaining, $note);

            $before = $this->quantities($locked, $jobs);
            $this->storeQuantities($jobs->pluck('shipment')->filter()->unique('id'), $delivered);
            $followUp = $remaining === 'replan' ? $this->followUp($locked, $left, (string) $data['needed_by'], $actor) : null;

            AuditLogger::record('request.delivery_confirmed', $locked, ['quantities' => $before], [
                'quantities' => $delivered, 'remaining' => $remaining, 'follow_up' => $followUp?->code, 'note' => $note === '' ? null : $note,
            ]);

            return $this->requests->transition($locked, RequestStatus::Closed, $actor, $note === '' ? null : $note);
        });
    }

    /** @return Collection<int, TripJob> on trips of approved plans, oldest first */
    private function jobs(DistributionRequest $request): Collection
    {
        return TripJob::query()->with(['trip.vehicle:id,plate_no', 'shipment'])->where('distribution_request_id', $request->id)
            ->where('status', '!=', TripJobStatus::Cancelled->value)
            ->whereHas('shipment', fn ($q) => $q->where('status', '!=', ShipmentStatus::Cancelled->value))
            ->whereHas('trip', fn ($q) => $q->where('status', '!=', TripStatus::Cancelled->value)
                ->whereHas('plan', fn ($q) => $q->where('status', PlanStatus::Active->value)))
            ->get()->sortBy(fn (TripJob $job) => [$job->trip->trip_date, $job->trip->code, $job->seq])->values();
    }

    /** Null while a trip that carries the line has no result with quantities. */
    private function reported(RequestItem $item, Collection $shipments): ?float
    {
        $carrying = $shipments->filter(fn (Shipment $s) => $s->plannedQtyFor($item->id) > 0);
        if ($item->qty === null || $carrying->isEmpty() || $carrying->contains(fn (Shipment $s) => $s->actual_qty === null)) {
            return null;
        }

        return round($carrying->sum(fn (Shipment $s) => $s->actualQtyFor($item->id)), 3);
    }

    /** @return array<string, float|null> by item id */
    private function quantities(DistributionRequest $request, Collection $jobs): array
    {
        $shipments = $jobs->pluck('shipment')->filter()->unique('id');

        return $request->items->whereNotNull('qty')->mapWithKeys(fn (RequestItem $i) => [$i->id => $this->reported($i, $shipments)])->all();
    }

    /**
     * Every line with a quantity must be answered, within what was asked.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, float> by item id
     */
    private function deliveredQuantities(DistributionRequest $request, array $rows): array
    {
        $given = collect($rows)->mapWithKeys(fn (array $row) => [strtolower((string) $row['request_item_id']) => (float) $row['delivered_qty']]);
        $countable = $request->items->whereNotNull('qty')->keyBy('id');
        if ($given->keys()->diff($countable->keys())->isNotEmpty()) {
            throw ValidationException::withMessages(['items' => [Language::pick('Ada barang yang bukan bagian dari permintaan ini.', 'Some items are not part of this request.')]]);
        }

        $out = [];
        $errors = [];
        foreach ($countable as $id => $item) {
            $qty = $given->get($id);
            if ($qty === null) {
                $errors[] = Language::pick("Isi jumlah terkirim untuk {$item->description}.", "Enter the delivered quantity of {$item->description}.");
            } elseif ($qty > (float) $item->qty + self::EPSILON) {
                $errors[] = Language::pick("Jumlah terkirim {$item->description} melebihi permintaan.", "The delivered quantity of {$item->description} is above the request.");
            } else {
                $out[$id] = round($qty, 3);
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages(['items' => $errors]);
        }

        return $out;
    }

    /**
     * What did not arrive, by item id. Lines without a quantity count as left only when every trip failed.
     *
     * @param  array<string, float>  $delivered
     * @return array<string, float|null>
     */
    private function left(DistributionRequest $request, array $delivered, Collection $jobs): array
    {
        $failed = $jobs->isNotEmpty() && $jobs->every(fn (TripJob $job) => $job->status === TripJobStatus::Failed);
        $left = [];
        foreach ($request->items as $item) {
            if ($item->qty === null) {
                if ($failed) {
                    $left[$item->id] = null;
                }
            } elseif ((float) $item->qty - $delivered[$item->id] > self::EPSILON) {
                $left[$item->id] = round((float) $item->qty - $delivered[$item->id], 3);
            }
        }

        return $left;
    }

    /** @param  array<string, float|null>  $left */
    private function assertExplained(array $left, ?string $remaining, string $note): void
    {
        if ($left === []) {
            return;
        }
        $errors = [];
        if ($remaining === null) {
            $errors['remaining'] = [Language::pick('Pilih apa yang dilakukan dengan barang yang belum terkirim.', 'Choose what happens to the goods that were not delivered.')];
        }
        if (mb_strlen($note) < 5) {
            $errors['note'] = [Language::pick('Alasan wajib diisi, minimal 5 karakter.', 'A reason is required, at least 5 characters.')];
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * Spreads the confirmed quantities over the shipments in order, each up to what it carried.
     *
     * @param  Collection<int, Shipment>  $shipments
     * @param  array<string, float>  $delivered
     */
    private function storeQuantities(Collection $shipments, array $delivered): void
    {
        foreach ($shipments as $shipment) {
            $actual = [];
            foreach ($shipment->planned_qty ?? [] as $line) {
                $id = (string) $line['request_item_id'];
                $qty = min((float) $line['qty'], $delivered[$id] ?? 0.0);
                if (isset($delivered[$id])) {
                    $delivered[$id] = max(0.0, $delivered[$id] - $qty);
                }
                $actual[] = ['request_item_id' => $id, 'qty' => round($qty, 3)];
            }
            $shipment->update(['actual_qty' => $actual]);
        }
    }

    /**
     * A new request for the goods that are left, ready to plan: the same customer, stops and reference, with the cargo
     * dimensions in proportion. It is not an ERP document itself; the delivery status of the order follows `follow_up_of_id`.
     *
     * @param  array<string, float|null>  $left
     */
    private function followUp(DistributionRequest $request, array $left, string $neededBy, User $actor): DistributionRequest
    {
        $share = $this->share($request, $left);
        $new = $request->replicate([
            'code', 'status', 'source', 'erp_system', 'erp_doc_type', 'erp_doc_no', 'erp_doc_no_display', 'erp_revision', 'erp_payload_hash',
            'erp_snapshot', 'erp_pickups', 'last_human_edit_at', 'decided_at', 'decided_by', 'decision_note', 'completed_by',
        ]);
        $new->forceFill([
            'code' => $this->requests->nextCode(), 'status' => RequestStatus::Validated, 'source' => 'manual', 'follow_up_of_id' => $request->follow_up_of_id ?? $request->id,
            'needed_by' => BusinessDay::end($neededBy), 'entered_by' => $actor->id, 'submitted_by' => $actor->id, 'submitted_at' => now(),
            'validated_by' => $actor->id, 'validated_at' => now(),
        ]);
        foreach (self::CARGO as $column => $decimals) {
            if ($request->{$column} !== null) {
                $new->{$column} = max(10 ** -$decimals, round((float) $request->{$column} * $share, $decimals));
            }
        }
        $new->save();

        $line = 0;
        foreach ($request->items->sortBy('line_no') as $item) {
            if (! array_key_exists($item->id, $left)) {
                continue;
            }
            $part = $left[$item->id] === null ? 1.0 : $left[$item->id] / (float) $item->qty;
            $copy = $item->replicate();
            $copy->forceFill([
                'distribution_request_id' => $new->id, 'line_no' => ++$line, 'qty' => $left[$item->id],
                'weight_kg' => $item->weight_kg === null ? null : max(0.01, round((float) $item->weight_kg * $part, 2)),
                'volume_m3' => $item->volume_m3 === null ? null : max(0.001, round((float) $item->volume_m3 * $part, 3)),
            ])->save();
        }
        foreach ($request->locations as $location) {
            $location->replicate()->forceFill(['distribution_request_id' => $new->id])->save();
        }
        AuditLogger::record('request.created', $new, null, ['code' => $new->code, 'status' => $new->status->value, 'note' => Language::pick("Lanjutan dari {$request->code}", "Follow-up of {$request->code}")]);

        return $new;
    }

    /** The part of the cargo that is left: by weight when every line has one, else by quantity. */
    private function share(DistributionRequest $request, array $left): float
    {
        $lines = $request->items->whereNotNull('qty')->filter(fn (RequestItem $i) => (float) $i->qty > 0);
        $byWeight = $lines->every(fn (RequestItem $i) => (float) $i->weight_kg > 0);
        $size = fn (RequestItem $i) => $byWeight ? (float) $i->weight_kg : (float) $i->qty;
        $total = $lines->sum($size);

        return $total <= 0 ? 1.0 : min(1.0, $lines->sum(fn (RequestItem $i) => $size($i) * (($left[$i->id] ?? 0.0) / (float) $i->qty)) / $total);
    }

    /** @return array{id: string, code: string, status: string} */
    private function brief(DistributionRequest $request): array
    {
        return ['id' => $request->id, 'code' => $request->code, 'status' => $request->status->value];
    }
}
