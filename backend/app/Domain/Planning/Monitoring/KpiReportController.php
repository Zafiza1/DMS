<?php

namespace App\Domain\Planning\Monitoring;

use App\Http\Controllers\Controller;
use App\Support\BusinessDay;
use App\Support\Language\Language;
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

        $to = isset($filters['to']) ? CarbonImmutable::parse($filters['to']) : BusinessDay::today();
        $from = isset($filters['from']) ? CarbonImmutable::parse($filters['from']) : $to->subDays(29);
        if ($from->gt($to)) {
            throw ValidationException::withMessages(['from' => Language::pick('Tanggal awal harus sebelum tanggal akhir.', 'The start date must be before the end date.')]);
        }
        if ($from->diffInDays($to) + 1 > KpiReport::MAX_DAYS) {
            throw ValidationException::withMessages(['to' => Language::pick('Periode maksimal '.KpiReport::MAX_DAYS.' hari.', 'The period is at most '.KpiReport::MAX_DAYS.' days.')]);
        }

        return response()->json(['data' => $this->report->build($from, $to)]);
    }
}
