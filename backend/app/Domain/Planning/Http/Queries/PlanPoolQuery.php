<?php

namespace App\Domain\Planning\Http\Queries;

use App\Domain\Locations\Models\Location;
use App\Domain\Locations\Services\LocationKey;
use App\Domain\Planning\Enums\ShipmentStatus;
use App\Domain\Planning\Models\Shipment;
use App\Domain\Planning\Services\CylinderAllocator;
use App\Domain\Planning\Services\PlanBuilder;
use App\Domain\Requests\Enums\CargoClass;
use App\Domain\Requests\Enums\RequestPriority;
use App\Domain\Requests\Enums\RequestStatus;
use App\Domain\Requests\Models\DistributionRequest;
use App\Support\Language\Language;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * GET /plans/pool (FR-012a): validated requests with something left to plan. Filters are ANDed; `meta.total` is the
 * size of the unfiltered pool and `meta.shown` the size after filtering ("Menampilkan N dari M order").
 *
 * `remainingQty` per item is the requested quantity minus what shipments of draft, pending and active plans carry
 * (cancelled shipments carry nothing). `limit` caps `data` at 200 (default 50); narrow with filters, `meta.shown` says how many match. A request whose lines are all fully allocated leaves the pool; one still
 * partly free (cylinders split over trips) stays, with `linkedPlan` showing where the rest went.
 */
class PlanPoolQuery
{
    /** ERP warnings that may make the trip pointless. */
    private const ERP_NOTICES = ['ERP_DOCUMENT_CANCELLED', 'ERP_PO_RECEIVED', 'ERP_PO_PARTLY_RECEIVED', 'ERP_PO_CLOSED'];

    /** @return array{data: list<array<string, mixed>>, meta: array{shown: int, total: int, limit: int}} */
    public function run(Request $request): array
    {
        $f = $request->validate([
            'q' => ['nullable', 'string', 'min:2', 'max:100'],
            'type' => ['nullable', 'string', 'max:200', 'regex:/^[A-Za-z0-9_-]+(,[A-Za-z0-9_-]+)*$/'],
            'department' => ['nullable', 'string', 'max:300', 'regex:/^[A-Za-z0-9_-]+(,[A-Za-z0-9_-]+)*$/'],
            'priority' => ['nullable', 'string', 'max:100'],
            'neededFrom' => ['nullable', 'date'],
            'neededTo' => ['nullable', 'date'],
            'region' => ['nullable', 'string', 'min:2', 'max:80'],
            'locationId' => ['nullable', 'uuid'],
            'cargoClass' => ['nullable', 'string', 'max:200'],
            'source' => ['nullable', Rule::in(['erp', 'manual'])],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        foreach (['priority' => array_column(RequestPriority::cases(), 'value'), 'cargoClass' => CargoClass::values()] as $key => $allowed) {
            if (isset($f[$key]) && array_diff($this->list($f[$key]), $allowed) !== []) {
                throw ValidationException::withMessages([$key => [Language::pick('Nilai penyaring tidak dikenal.', 'Unknown filter value.')]]);
            }
        }
        if (isset($f['department'])) { // a list of department ids or codes; a mix is fine, anything else cannot match
            $f['department'] = implode(',', $this->list($f['department']));
        }

        $liveByRequest = $this->liveQuantities();
        $open = $this->stillOpen($liveByRequest);

        // In the pool: validated, and either in no live plan (subquery, so the list never grows with live plans)
        // or in one but with quantity left (a short list: only requests that are partly planned).
        $pool = fn (): Builder => DistributionRequest::query()
            ->where('status', RequestStatus::Validated->value)
            ->where(fn ($q) => $q
                ->whereNotIn('id', Shipment::query()->select('distribution_request_id')
                    ->where('status', '!=', ShipmentStatus::Cancelled->value)
                    ->whereHas('plan', fn ($p) => $p->whereIn('status', array_map(fn ($s) => $s->value, PlanBuilder::LIVE_STATUSES))))
                ->when($open !== [], fn ($q) => $q->orWhereIn('id', $open)));

        $total = $pool()->count();
        $filtered = $this->filter($pool(), $f);
        $shown = (clone $filtered)->count();

        $limit = (int) ($f['limit'] ?? 50);
        $rows = $filtered
            ->with(['requestType', 'department', 'items', 'locations', 'warnings' => fn ($q) => $q->whereIn('code', self::ERP_NOTICES)->whereIn('status', ['open', 'acknowledged'])->orderByDesc('raised_at')])
            ->orderByRaw('needed_by IS NULL')->orderBy('needed_by')->orderBy('code')
            ->limit($limit)->get();

        $regions = Location::query()
            ->whereIn('id', $rows->flatMap->locations->pluck('location_id')->filter()->unique()->values())
            ->pluck('region', 'id');
        $plans = $this->plansOf($rows->pluck('id')->all());

        return [
            'data' => $rows->map(fn (DistributionRequest $r) => $this->row($r, $liveByRequest[$r->id] ?? [], $regions->all(), $plans[$r->id] ?? null))->values()->all(),
            'meta' => ['shown' => $shown, 'total' => $total, 'limit' => $limit],
        ];
    }

    /** @param  array<string, mixed>  $f */
    private function filter(Builder $query, array $f): Builder
    {
        $priorities = isset($f['priority'])
            ? array_values(array_intersect(explode(',', $f['priority']), array_column(RequestPriority::cases(), 'value')))
            : null;

        return $query
            ->when(isset($f['q']), fn ($q) => $this->search($q, $f['q']))
            ->when(isset($f['type']), fn ($q) => $q->whereHas('requestType', fn ($t) => $t->whereIn('code', $this->list($f['type']))))
            ->when(isset($f['department']), fn ($q) => $this->departments($q, $f['department']))
            ->when($priorities !== null, fn ($q) => $q->whereIn('priority', $priorities))
            ->when(isset($f['neededFrom']), fn ($q) => $q->where('needed_by', '>=', Carbon::parse($f['neededFrom'])))
            ->when(isset($f['neededTo']), fn ($q) => $q->where('needed_by', '<=', $this->upper($f['neededTo'])))
            ->when(isset($f['region']), fn ($q) => $q->whereHas('locations', fn ($l) => $l->whereIn(
                'location_id', Location::query()->whereRaw('lower(region) = ?', [LocationKey::normalise($f['region'])])->select('id'))))
            ->when(isset($f['locationId']), fn ($q) => $q->whereHas('locations', fn ($l) => $l->where('location_id', $f['locationId'])))
            ->when(isset($f['cargoClass']), fn ($q) => $q->whereHas('items', fn ($i) => $i->whereIn('cargo_class', $this->list($f['cargoClass']))))
            ->when(isset($f['source']), fn ($q) => $q->where('source', $f['source']));
    }

    /** @return list<string> */
    private function list(string $csv): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $csv)), fn ($v) => $v !== ''));
    }

    /** Ids and codes are split so a code never reaches a uuid column (PostgreSQL 22P02). */
    private function departments(Builder $query, string $csv): void
    {
        $values = $this->list($csv);
        $ids = array_values(array_filter($values, fn ($v) => Str::isUuid($v)));
        $codes = array_values(array_diff($values, $ids));

        $query->where(fn ($w) => $w
            ->whereIn('department_id', $ids)
            ->orWhereHas('department', fn ($d) => $d->whereIn('code', $codes)));
    }

    /** Request code, business reference, requester name or a stop's location name. */
    private function search(Builder $query, string $text): void
    {
        $needle = '%'.strtr(mb_strtolower($text), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';

        $query->where(fn ($w) => $w
            ->whereRaw("LOWER(distribution_requests.code) LIKE ? ESCAPE '!'", [$needle])
            ->orWhereRaw("LOWER(distribution_requests.business_ref_no) LIKE ? ESCAPE '!'", [$needle])
            ->orWhereRaw("LOWER(distribution_requests.requester_name) LIKE ? ESCAPE '!'", [$needle])
            ->orWhereHas('locations', fn ($l) => $l->whereRaw("LOWER(location_name) LIKE ? ESCAPE '!'", [$needle])));
    }

    private function upper(string $value): Carbon
    {
        $date = Carbon::parse($value);

        return strlen($value) <= 10 ? $date->endOfDay() : $date;
    }

    /**
     * Quantity carried per request item by live plans.
     *
     * @return array<string, array<string, float>> request id => item id => qty
     */
    private function liveQuantities(): array
    {
        $out = [];
        Shipment::query()
            ->where('status', '!=', ShipmentStatus::Cancelled->value)
            ->whereHas('plan', fn ($q) => $q->whereIn('status', array_map(fn ($s) => $s->value, PlanBuilder::LIVE_STATUSES)))
            ->select(['id', 'distribution_request_id', 'planned_qty'])
            ->lazyById(500)
            ->each(function (Shipment $s) use (&$out) {
                foreach ($s->planned_qty ?? [] as $line) {
                    if (isset($line['request_item_id'], $line['qty'])) {
                        $out[$s->distribution_request_id][$line['request_item_id']] = ($out[$s->distribution_request_id][$line['request_item_id']] ?? 0.0) + (float) $line['qty'];
                    }
                }
            });

        return $out;
    }

    /**
     * Requests in live plans that still have quantity left on some line.
     *
     * @param  array<string, array<string, float>>  $live
     * @return list<string>
     */
    private function stillOpen(array $live): array
    {
        if ($live === []) {
            return [];
        }

        $closed = [];
        DistributionRequest::query()->with('items:id,distribution_request_id,qty')->whereIn('id', array_keys($live))->get()
            ->each(function (DistributionRequest $r) use ($live, &$closed) {
                if ($r->items->contains(fn ($i) => $i->qty !== null && (float) $i->qty - ($live[$r->id][$i->id] ?? 0.0) > 0.0005)) {
                    $closed[] = $r->id;
                }
            });

        return $closed;
    }

    /**
     * @param  list<string>  $requestIds
     * @return array<string, array{id: string, code: string, status: string}>
     */
    private function plansOf(array $requestIds): array
    {
        $out = [];
        Shipment::query()->with('plan:id,code,status')
            ->whereIn('distribution_request_id', $requestIds)
            ->where('status', '!=', ShipmentStatus::Cancelled->value)
            ->whereHas('plan', fn ($q) => $q->whereIn('status', array_map(fn ($s) => $s->value, PlanBuilder::LIVE_STATUSES)))
            ->orderBy('created_at')->get()
            ->each(function (Shipment $s) use (&$out) {
                $out[$s->distribution_request_id] ??= ['id' => $s->plan->id, 'code' => $s->plan->code, 'status' => $s->plan->status->value];
            });

        return $out;
    }

    /**
     * @param  array<string, float>  $carried
     * @param  array<string, string|null>  $regions
     * @param  array{id: string, code: string, status: string}|null  $plan
     * @return array<string, mixed>
     */
    private function row(DistributionRequest $r, array $carried, array $regions, ?array $plan): array
    {
        return [
            'id' => $r->id,
            'code' => $r->code,
            'type' => $r->requestType ? ['code' => $r->requestType->code, 'name' => $r->requestType->name] : null,
            'department' => $r->department?->name,
            'priority' => $r->priority->value,
            'isEmergency' => $r->is_emergency,
            'neededBy' => $r->needed_by?->toIso8601String(),
            'source' => $r->source,
            'erpNotice' => $r->warnings->first()?->code,
            'erpPickups' => $r->erp_pickups,
            'urgentReason' => $r->urgent_reason,
            'businessRef' => ['type' => $r->business_ref_type, 'no' => $r->business_ref_no],
            'requesterName' => $r->requester_name,
            'linkedPlan' => $plan,
            'locations' => $r->locations->sortBy('seq')->map(fn ($l) => [
                'id' => $l->id,
                'role' => $l->role,
                'name' => $l->location_name,
                'locationId' => $l->location_id,
                'region' => $l->location_id ? ($regions[$l->location_id] ?? null) : null,
            ])->values()->all(),
            'items' => $r->items->sortBy('line_no')->map(fn ($i) => [
                'id' => $i->id,
                'lineNo' => $i->line_no,
                'description' => $i->description,
                'qty' => $i->qty,
                'uom' => $i->uom,
                'weightKg' => $i->weight_kg,
                'cargoClass' => $i->cargo_class,
                'isCylinder' => CylinderAllocator::isCylinder($i),
                'remainingQty' => $i->qty === null ? null : max(0.0, round((float) $i->qty - ($carried[$i->id] ?? 0.0), 3)),
            ])->values()->all(),
        ];
    }
}
