<?php

namespace App\Domain\Requests\Http\Queries;

use App\Domain\Identity\Models\Role;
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
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * GET /requests — the requester's list and the Distribution queue (FR-010, T-029, UI-UX SCR-02).
 *
 * Filters: status (comma list), type (request type code), dept (department code), priority (comma
 * list), emergency, dueBefore/dueAfter (needed_by), overdue (needed_by in the past, request not
 * closed/cancelled/rejected), region (text in a location's name or address — there is no region master
 * yet), inPlan (a non-cancelled shipment in a draft/pending/active plan).
 *
 * Sorts:
 * - `created` (default): newest first.
 * - `priority`: emergency first, then urgent → high → normal → low, then earliest needed_by (none last).
 * - `needed_by`: earliest needed_by first (none last), then the priority order.
 * The queue sorts run over a derived table holding the sort keys as plain columns, so cursor
 * pagination can compare them (it cannot page over raw ORDER BY expressions).
 *
 * Each row carries `linkedPlan` {id, code, status} when the request is in a live plan.
 */
class RequestListQuery
{
    /** Roles that see every request; an approver sees their department; everyone else their own. */
    private const DISTRIBUTION_ROLES = [Role::ADMIN, Role::MANAGER, Role::PLANNER, Role::AUDITOR];

    /** Far-future stand-in so requests without a deadline sort last (portable across SQLite and PostgreSQL). */
    private const NO_DEADLINE = '9999-12-31 23:59:59';

    /** Requests with no work left; never reported as overdue. */
    private const FINISHED_STATUSES = [RequestStatus::Closed, RequestStatus::Cancelled, RequestStatus::Rejected];

    public function paginate(Request $request, User $user): CursorPaginator
    {
        $filters = $request->validate([
            'sort' => ['nullable', Rule::in(['created', 'priority', 'needed_by'])],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
            'dept' => ['nullable', 'string', 'max:20'],
            'region' => ['nullable', 'string', 'min:2', 'max:100'],
            'overdue' => ['nullable', 'boolean'],
            'inPlan' => ['nullable', 'boolean'],
            'priority' => ['nullable', 'string', 'max:100'],
            'dueBefore' => ['nullable', 'date'],
            'dueAfter' => ['nullable', 'date'],
        ]);

        $base = DistributionRequest::query();
        $this->scope($base, $user);
        $this->filter($base, $request, $filters);

        $sort = $filters['sort'] ?? 'created';
        $query = $sort === 'created'
            ? $base->orderByDesc('created_at')->orderByDesc('id')
            : $this->queueOrder($base, $sort);

        $page = $query->with(['requestType', 'requester.department', 'department'])
            ->cursorPaginate((int) ($filters['limit'] ?? 20));

        $this->attachLinkedPlans($page->getCollection());

        return $page;
    }

    private function scope(Builder $query, User $user): void
    {
        if ($user->hasAnyRole(self::DISTRIBUTION_ROLES)) {
            return;
        }
        if ($user->hasRole(Role::APPROVER) && $user->department_id) {
            $query->where('department_id', $user->department_id);

            return;
        }
        $query->where('requester_user_id', $user->id);
    }

    /** @param  array<string, mixed>  $filters  validated new-style filters */
    private function filter(Builder $query, Request $request, array $filters): void
    {
        $priorities = isset($filters['priority'])
            ? array_values(array_intersect(explode(',', $filters['priority']), array_column(RequestPriority::cases(), 'value')))
            : null;

        $query
            ->when($request->string('status')->isNotEmpty(), fn ($q) => $q->whereIn('status', explode(',', $request->string('status')->toString())))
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
            ->when(isset($filters['inPlan']), fn ($q) => $filters['inPlan']
                ? $q->whereExists($this->liveShipments())
                : $q->whereNotExists($this->liveShipments()));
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
