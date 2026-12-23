<?php

namespace App\Domain\Requests\Http\Queries;

use App\Domain\Requests\Enums\RequestPriority;
use App\Domain\Requests\Enums\RequestStatus;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestWarning;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * GET /requests/control-view — control on manual intake (FR-003a, API-SPEC 5.1).
 *
 * - `requests`: manual requests with no evidence attachment (cancelled ones excluded), newest first, cursor paginated.
 *   `evidenceRequired` is true when the channel (memo, email) normally comes with evidence; a submit no longer needs it (2026-12-23).
 * - `enterers`: per Admin who entered manual requests in the period, the count, the urgent count and share
 *   (the enterer's own `requested_priority`, not the validator's), and how many lack evidence.
 * Period: `from`/`to` on `created_at` (a date-only `to` means the whole day). One grouped query plus one user lookup.
 */
class ManualIntakeControlQuery
{
    private const EVIDENCE_CHANNELS = ['memo', 'email'];

    public function paginate(Request $request): CursorPaginator
    {
        $filters = $this->filters($request);

        return $this->manual($filters)
            ->whereDoesntHave('attachments', fn ($a) => $a->where('purpose', 'evidence'))
            ->with(['requestType', 'department', 'enteredBy', 'openWarnings'])
            ->orderByDesc('created_at')->orderByDesc('id')
            ->cursorPaginate((int) ($filters['limit'] ?? 20));
    }

    /** @return list<array{enteredBy: array{id: string, name: string}|null, total: int, urgent: int, urgentShare: float, withoutEvidence: int}> */
    public function enterers(Request $request): array
    {
        $filters = $this->filters($request);
        $urgent = RequestPriority::Urgent->value;

        $rows = $this->manual($filters)
            ->reorder()
            ->selectRaw('entered_by, COUNT(*) AS total')
            ->selectRaw('SUM(CASE WHEN requested_priority = ? THEN 1 ELSE 0 END) AS urgent', [$urgent])
            ->selectRaw("SUM(CASE WHEN NOT EXISTS (SELECT 1 FROM request_attachments a WHERE a.distribution_request_id = distribution_requests.id AND a.purpose = 'evidence') THEN 1 ELSE 0 END) AS without_evidence")
            ->groupBy('entered_by')
            ->get();

        $names = User::query()->whereIn('id', $rows->pluck('entered_by')->filter())->pluck('name', 'id');

        return $rows->map(fn ($r) => [
            'enteredBy' => $r->entered_by ? ['id' => $r->entered_by, 'name' => $names[$r->entered_by] ?? null] : null,
            'total' => (int) $r->total,
            'urgent' => (int) $r->urgent,
            'urgentShare' => round((int) $r->urgent / max(1, (int) $r->total), 4),
            'withoutEvidence' => (int) $r->without_evidence,
        ])->sortByDesc('urgentShare')->values()->all();
    }

    /**
     * PC-07: open ERP anomaly hints (weight or quantity over the threshold, new partner, partner not in the location
     * master), newest first. A hint, not a block: the request is where it was; the Manager looks before validation.
     *
     * @return list<array{requestId: string, code: string, docType: ?string, docNo: ?string, reasons: list<string>, raisedAt: ?string}>
     */
    public function erpAnomalies(int $limit = 50): array
    {
        return RequestWarning::query()->where('code', 'ERP_ANOMALY')->where('status', 'open')
            ->with('request:id,code,erp_doc_type,erp_doc_no_display')
            ->orderByDesc('raised_at')->orderByDesc('id')->limit($limit)->get()
            ->map(fn (RequestWarning $w) => [
                'requestId' => $w->distribution_request_id, 'code' => (string) $w->request?->code,
                'docType' => $w->request?->erp_doc_type, 'docNo' => $w->request?->erp_doc_no_display,
                'reasons' => array_values((array) ($w->data['reasons'] ?? [])), 'raisedAt' => $w->raised_at?->toIso8601String(),
            ])->all();
    }

    /** @return array<string, mixed> */
    private function filters(Request $request): array
    {
        return $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
    }

    /** @param  array<string, mixed>  $filters */
    private function manual(array $filters): Builder
    {
        return DistributionRequest::query()
            ->where('source', 'manual')
            ->where('status', '!=', RequestStatus::Cancelled->value)
            ->when(isset($filters['from']), fn ($q) => $q->where('created_at', '>=', Carbon::parse($filters['from'])))
            ->when(isset($filters['to']), fn ($q) => $q->where('created_at', '<=', strlen($filters['to']) <= 10 ? Carbon::parse($filters['to'])->endOfDay() : Carbon::parse($filters['to'])));
    }
}
