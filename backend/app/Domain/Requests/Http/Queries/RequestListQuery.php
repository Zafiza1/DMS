<?php

namespace App\Domain\Requests\Http\Queries;

use App\Domain\Planning\Enums\ShipmentStatus;
use App\Domain\Planning\Models\Shipment;
use App\Domain\Planning\Services\PlanBuilder;
use App\Domain\Requests\Enums\RequestPriority;
use App\Domain\Requests\Enums\RequestStatus;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * GET /requests — the requester's list and the Distribution queue (FR-010, T-029, UI-UX SCR-02).
 *
 * Filters: status (comma list), type (request type code), dept (department code), priority (comma
 * list), emergency, dueBefore/dueAfter (needed_by), overdue (needed_by in the past, request not
 * closed/cancelled/rejected), region (text in a location's name or address — there is no region master
 * yet), inPlan (a non-cancelled shipment in a draft/pending/active plan).
 * FR-009 (T-057), all ANDed: source (erp|manual), department (comma list of ids or codes), neededFrom/neededTo,
 * createdFrom/createdTo, locationId, cargoClass (comma list), enteredBy (user id), q (code, business ref,
 * requester name, location name).
 *
 * Sorts:
 * - `created` (default): newest first.
 * - `priority`: emergency first, then urgent → high → normal → low, then earliest needed_by (none last).
 * - `needed_by`: earliest needed_by first (none last), then the priority order.
 * The queue sorts run over a derived table holding the sort keys as plain columns, so cursor
 * pagination can compare them (it cannot page over raw ORDER BY expressions).
 *
 * Each row carries `linkedPlan` {id, code, status} when the request is in a live plan, and its stops
 * (`locations`, by seq) so the list can show the destination.
 */
class RequestListQuery
{
    /** Far-future stand-in so requests without a deadline sort last (portable across SQLite and PostgreSQL). */
    private const NO_DEADLINE = '9999-12-31 23:59:59';

    /** Requests with no work left; never reported as overdue. */
    private const FINISHED_STATUSES = [RequestStatus::Closed, RequestStatus::Cancelled, RequestStatus::Rejected];

    public function paginate(Request $request, User $user): CursorPaginator
    {
        $filters = $this->validated($request);

        $base = DistributionRequest::query();
        $this->scope($base, $user);
        $this->filter($base, $request, $filters);

        $sort = $filters['sort'] ?? 'created';
        $query = $sort === 'created'
            ? $base->orderByDesc('created_at')->orderByDesc('id')
            : $this->queueOrder($base, $sort);

        $page = $query->with(['requestType', 'requester.department', 'department', 'enteredBy', 'openWarnings', 'locations'])
            ->cursorPaginate((int) ($filters['limit'] ?? 20));

        $this->attachLinkedPlans($page->getCollection());

        return $page;
    }

    /**
     * GET /requests/summary — counts for the list's summary cards and status tabs. Takes the same filters
     * as the list except `status` (the counts are per status), so the cards follow the chosen period.
     *
     * @return array{total: int, byStatus: array<string, int>, overdue: int, urgent: int}
     */
    public function summary(Request $request, User $user): array
    {
        $filters = $this->validated($request);

        $base = DistributionRequest::query();
        $this->scope($base, $user);
        $this->filter($base, $request, $filters, withStatus: false);

        $byStatus = array_fill_keys(array_map(fn (RequestStatus $s) => $s->value, RequestStatus::cases()), 0);
        foreach ((clone $base)->toBase()->select('status')->selectRaw('COUNT(*) AS n')->groupBy('status')->get() as $row) {
            $byStatus[$row->status] = (int) $row->n;
        }

        $finished = array_map(fn (RequestStatus $s) => $s->value, self::FINISHED_STATUSES);
        $open = (clone $base)->whereNotIn('status', $finished);

        return [
            'total' => array_sum($byStatus),
            'byStatus' => $byStatus,
            'overdue' => (clone $open)->whereNotNull('needed_by')->where('needed_by', '<', now())->count(),
            'urgent' => (clone $open)->where(fn ($q) => $q->where('priority', RequestPriority::Urgent->value)->orWhere('is_emergency', true))->count(),
        ];
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'sort' => ['nullable', Rule::in(['created', 'priority', 'needed_by'])],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
            'dept' => ['nullable', 'string', 'max:20'],
            'region' => ['nullable', 'string', 'min:2', 'max:100'],
            'overdue' => ['nullable', 'boolean'],
            'inPlan' => ['nullable', 'boolean'],
            'priority' => ['nullable', 'string', 'max:100'],
            'dueBefore' => ['nullable', 'date'],
            'dueAfter' => ['nullable', 'date'],
            // FR-009 (T-057)
            'source' => ['nullable', Rule::in(['erp', 'manual'])],
            'department' => ['nullable', 'string', 'max:300'],
            'neededFrom' => ['nullable', 'date'],
            'neededTo' => ['nullable', 'date'],
            'createdFrom' => ['nullable', 'date'],
            'createdTo' => ['nullable', 'date'],
            'locationId' => ['nullable', 'uuid'],
            'cargoClass' => ['nullable', 'string', 'max:200'],
            'enteredBy' => ['nullable', 'uuid'],
            'q' => ['nullable', 'string', 'min:2', 'max:100'],
        ]);
    }

    private function scope(Builder $query, User $user): void
    {
        // `request:view` sees every request (no department scoping, SP §5.1); anyone else sees nothing (fail closed).
        if (! $user->hasPermission('request:view')) {
            $query->whereRaw('1 = 0');
        }
    }

    /** @param  array<string, mixed>  $filters  validated new-style filters */
    private function filter(Builder $query, Request $request, array $filters, bool $withStatus = true): void
    {
        $priorities = isset($filters['priority'])
            ? array_values(array_intersect(explode(',', $filters['priority']), array_column(RequestPriority::cases(), 'value')))
            : null;

        $query
            ->when($withStatus && $request->string('status')->isNotEmpty(), fn ($q) => $q->whereIn('status', explode(',', $request->string('status')->toString())))
            ->when($request->string('type')->isNotEmpty(), fn ($q) => $q->whereHas('requestType', fn ($t) => $t->where('code', $request->string('type'))))
            ->when(isset($filters['dept']), fn ($q) => $q->whereHas('department', fn ($d) => $d->where('code', $filters['dept'])))
            ->when($priorities !== null, fn ($q) => $q->whereIn('priority', $priorities))
            ->when($request->boolean('emergency'), fn ($q) => $q->where('is_emergency', true))
            ->when($request->filled('dueBefore'), fn ($q) => $q->where('needed_by', '<=', $request->date('dueBefore')))
            ->when($request->filled('dueAfter'), fn ($q) => $q->where('needed_by', '>=', $request->date('dueAfter')))
            // Overdue is about work still to do: finished, rejected or cancelled requests are never overdue.
            ->when(! empty($filters['overdue']), fn ($q) => $q->whereNotNull('needed_by')->where('needed_by', '<', now())
                ->whereNotIn('status', array_map(fn (RequestStatus $s) => $s->value, self::FINISHED_STATUSES)))
            ->when(isset($filters['region']), function ($q) use ($filters) {
                // '!' as LIKE escape: portable, unlike a backslash inside an SQL string literal.
                $needle = '%'.strtr(mb_strtolower($filters['region']), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
                $q->whereHas('locations', fn ($l) => $l->where(fn ($w) => $w
                    ->whereRaw("LOWER(location_name) LIKE ? ESCAPE '!'", [$needle])
                    ->orWhereRaw("LOWER(address) LIKE ? ESCAPE '!'", [$needle])));
            })
            ->when(isset($filters['source']), fn ($q) => $q->where('source', $filters['source']))
            ->when(isset($filters['department']), fn ($q) => $this->filterDepartments($q, $filters['department']))
            ->when(isset($filters['neededFrom']), fn ($q) => $q->where('needed_by', '>=', $this->bound($filters['neededFrom'], false)))
            ->when(isset($filters['neededTo']), fn ($q) => $q->where('needed_by', '<=', $this->bound($filters['neededTo'], true)))
            ->when(isset($filters['createdFrom']), fn ($q) => $q->where('created_at', '>=', $this->bound($filters['createdFrom'], false)))
            ->when(isset($filters['createdTo']), fn ($q) => $q->where('created_at', '<=', $this->bound($filters['createdTo'], true)))
            ->when(isset($filters['locationId']), fn ($q) => $q->whereHas('locations', fn ($l) => $l->where('location_id', $filters['locationId'])))
            ->when(isset($filters['cargoClass']), fn ($q) => $q->whereHas('items', fn ($i) => $i->whereIn('cargo_class', explode(',', $filters['cargoClass']))))
            ->when(isset($filters['enteredBy']), fn ($q) => $q->where('entered_by', $filters['enteredBy']))
            ->when(isset($filters['q']), fn ($q) => $this->search($q, $filters['q']))
            ->when(isset($filters['inPlan']), fn ($q) => $filters['inPlan']
                ? $q->whereExists($this->liveShipments())
                : $q->whereNotExists($this->liveShipments()));
    }

    /** `department`: a comma list of ids or codes (FR-009). Ids and codes are split so a code never reaches a uuid column. */
    private function filterDepartments(Builder $query, string $list): void
    {
        $values = array_values(array_filter(array_map('trim', explode(',', $list)), fn ($v) => $v !== ''));
        $ids = array_values(array_filter($values, fn ($v) => Str::isUuid($v)));
        $codes = array_values(array_diff($values, $ids));

        $query->where(fn ($w) => $w
            ->whereIn('department_id', $ids)
            ->orWhereHas('department', fn ($d) => $d->whereIn('code', $codes)));
    }

    /** `q`: case-insensitive text over code, business ref, requester name and a stop's location name (FR-009). */
    private function search(Builder $query, string $text): void
    {
        $needle = '%'.strtr(mb_strtolower($text), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';

        $query->where(fn ($w) => $w
            ->whereRaw("LOWER(distribution_requests.code) LIKE ? ESCAPE '!'", [$needle])
            ->orWhereRaw("LOWER(distribution_requests.business_ref_no) LIKE ? ESCAPE '!'", [$needle])
            ->orWhereRaw("LOWER(distribution_requests.requester_name) LIKE ? ESCAPE '!'", [$needle])
            ->orWhereHas('locations', fn ($l) => $l->whereRaw("LOWER(location_name) LIKE ? ESCAPE '!'", [$needle])));
    }

    /** A date-only upper bound means the whole day; a lower bound or a full timestamp is taken as given. */
    private function bound(string $value, bool $upper): Carbon
    {
        $date = Carbon::parse($value);

        return $upper && strlen($value) <= 10 ? $date->endOfDay() : $date;
    }

    /** Correlated sub-query: a non-cancelled shipment of this request in a draft, pending or active plan. */
    private function liveShipments(): Closure
    {
        $statuses = array_map(fn ($s) => $s->value, PlanBuilder::LIVE_STATUSES);

        return fn ($q) => $q->select(DB::raw(1))
            ->from('shipments')
            ->join('distribution_plans', 'distribution_plans.id', '=', 'shipments.plan_id')
            ->whereColumn('shipments.distribution_request_id', 'distribution_requests.id')
            ->where('shipments.status', '!=', ShipmentStatus::Cancelled->value)
            ->whereIn('distribution_plans.status', $statuses);
    }

    private function queueOrder(Builder $base, string $sort): Builder
    {
        $rank = 'CASE WHEN is_emergency THEN 0'
            .' WHEN priority = '."'".RequestPriority::Urgent->value."'".' THEN 1'
            .' WHEN priority = '."'".RequestPriority::High->value."'".' THEN 2'
            .' WHEN priority = '."'".RequestPriority::Normal->value."'".' THEN 3 ELSE 4 END';

        $inner = $base->select('distribution_requests.*')
            ->selectRaw("{$rank} AS queue_rank")
            ->selectRaw('COALESCE(needed_by, ?) AS due_sort', [self::NO_DEADLINE]);

        $outer = DistributionRequest::query()->fromSub($inner, 'distribution_requests');

        return $sort === 'priority'
            ? $outer->orderBy('queue_rank')->orderBy('due_sort')->orderBy('id')
            : $outer->orderBy('due_sort')->orderBy('queue_rank')->orderBy('id');
    }

    /** One query for the page: the live plan (draft/pending/active) each request belongs to, if any. */
    private function attachLinkedPlans(Collection $requests): void
    {
        $plans = Shipment::query()
            ->with('plan:id,code,status')
            ->whereIn('distribution_request_id', $requests->pluck('id'))
            ->where('status', '!=', ShipmentStatus::Cancelled->value)
            ->whereHas('plan', fn ($p) => $p->whereIn('status', PlanBuilder::LIVE_STATUSES))
            ->orderBy('plan_id') // deterministic if the one-live-plan rule were ever broken
            ->get()
            ->unique('distribution_request_id')
            ->mapWithKeys(fn (Shipment $s) => [$s->distribution_request_id => $s->plan]);

        $requests->each(fn (DistributionRequest $r) => $r->setRelation('linkedPlan', $plans->get($r->id)));
    }
}
