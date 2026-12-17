<?php

namespace App\Domain\Planning\Monitoring;

use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** `GET /reports/kpis?from=&to=` (API-SPEC §5.7, FR-061): Manager and Super Admin (`kpi:view`). Default: last 30 days. */
class KpiReportController extends Controller
{
    public function __construct(private readonly KpiReport $report) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermission('kpi:view'), 403);

        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $to = isset($filters['to']) ? CarbonImmutable::parse($filters['to']) : CarbonImmutable::today();
        $from = isset($filters['from']) ? CarbonImmutable::parse($filters['from']) : $to->subDays(29);
        if ($from->gt($to)) {
            throw ValidationException::withMessages(['from' => 'Tanggal awal harus sebelum tanggal akhir.']);
        }
        if ($from->diffInDays($to) + 1 > KpiReport::MAX_DAYS) {
            throw ValidationException::withMessages(['to' => 'Periode maksimal '.KpiReport::MAX_DAYS.' hari.']);
        }

        return response()->json(['data' => $this->report->build($from, $to)]);
    }
}
