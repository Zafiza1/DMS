<?php

namespace App\Domain\Requests\Http\Queries;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestApproval;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Who did what to a request, and when, read from the append-only audit trail. Only the action, the status change, the
 * changed field names and the reviewer's note leave here: no IP address, browser or other audit value.
 */
class RequestHistoryQuery
{
    /** The operation's day: a date filter means that day in Indonesia. */
    private const ZONE = 'Asia/Jakarta';

    /** @return array{data: list<array<string, mixed>>, meta: array{next_cursor: ?string}} */
    public function page(Request $request): array
    {
        $filters = $request->validate([
            'request' => ['nullable', 'uuid'],
            'q' => ['nullable', 'string', 'max:100'],
            'action' => ['nullable', 'string', 'max:60', 'regex:/\Arequest\.[a-z_]+\z/'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $page = AuditLog::query()->with('actor:id,name')
            ->select(['id', 'actor_user_id', 'action', 'entity_id', 'before', 'after', 'created_at'])
            ->where('entity_type', (new DistributionRequest)->getMorphClass())->whereNotNull('entity_id')
            ->when($filters['request'] ?? null, fn ($q, $id) => $q->where('entity_id', $id))
            ->when($filters['action'] ?? null, fn ($q, $action) => $q->where('action', $action))
            ->when($filters['from'] ?? null, fn ($q, $day) => $q->where('created_at', '>=', Carbon::parse($day, self::ZONE)->startOfDay()->utc()))
            ->when($filters['to'] ?? null, fn ($q, $day) => $q->where('created_at', '<=', Carbon::parse($day, self::ZONE)->endOfDay()->utc()))
            ->when(filled($filters['q'] ?? null), function ($q) use ($filters) {
                $needle = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($filters['q'])).'%';
                $q->whereIn('entity_id', DistributionRequest::query()->select('id')->where(fn ($w) => $w
                    ->whereRaw("LOWER(code) LIKE ? ESCAPE '!'", [$needle])
                    ->orWhereRaw("LOWER(business_ref_no) LIKE ? ESCAPE '!'", [$needle])));
            })
            ->orderByDesc('created_at')->orderByDesc('id')
            ->cursorPaginate($filters['limit'] ?? 50);

        $rows = collect($page->items());
        $requests = DistributionRequest::query()->whereIn('id', $rows->pluck('entity_id')->unique())->get(['id', 'code', 'business_ref_no'])->keyBy('id');
        $notes = RequestApproval::query()->whereIn('distribution_request_id', $requests->keys())->whereNotNull('note')->get()->groupBy('distribution_request_id');

        return ['data' => $rows->map(fn (AuditLog $log) => [
            'id' => $log->id,
            'at' => $log->created_at->toIso8601String(),
            'action' => $log->action,
            'actor' => $log->actor?->name,
            'request' => ['id' => $log->entity_id, 'code' => $requests->get($log->entity_id)?->code, 'refNo' => $requests->get($log->entity_id)?->business_ref_no],
            'fromStatus' => $this->text($log->before, 'status'),
            'toStatus' => $this->text($log->after, 'status'),
            'fields' => array_values(array_filter((array) ($log->after['fields'] ?? []), 'is_string')),
            'note' => $this->noteOf($log, $notes->get($log->entity_id, collect())),
        ])->all(), 'meta' => ['next_cursor' => $page->nextCursor()?->encode()]];
    }

    /** @param array<string, mixed>|null $values */
    private function text(?array $values, string $key): ?string
    {
        return is_string($values[$key] ?? null) ? $values[$key] : null;
    }

    /** The approval row is written with the audit row, by the same person. @param Collection<int, RequestApproval> $approvals */
    private function noteOf(AuditLog $log, Collection $approvals): ?string
    {
        // The reason at closing, and where a follow-up request comes from, are in the audit row itself.
        if (in_array($log->action, ['request.delivery_confirmed', 'request.created'], true)) {
            return is_string($log->after['note'] ?? null) ? $log->after['note'] : null;
        }

        return $approvals->first(fn (RequestApproval $a) => $a->approver_user_id === $log->actor_user_id
            && abs($a->decided_at->getTimestamp() - $log->created_at->getTimestamp()) <= 2)?->note;
    }
}
