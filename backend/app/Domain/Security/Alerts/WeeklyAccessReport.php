<?php

namespace App\Domain\Security\Alerts;

use App\Domain\Identity\Models\Role;
use App\Domain\Notifications\Services\Notifier;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * T-084 (PC-06, Q-S7-2): weekly access report to the Manager. Last 7 days of privileged changes, PII reveals,
 * discards, assist sessions and the current role anomalies, plus alert counts per rule. Delivered in-app (event
 * `security.weekly_report`, the headline numbers in the text) and in full to the `security` log. Counts and user ids
 * only; no KTP/SIM values, no request content.
 */
class WeeklyAccessReport
{
    public function __construct(private readonly Notifier $notifier) {}

    /** @return array<string, mixed> */
    public function build(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $from = $now->subDays(7);
        $audit = fn (array $actions) => DB::table('audit_logs')->whereIn('action', $actions)->whereBetween('created_at', [$from, $now]);

        $privileged = $audit(['role.change_requested', 'role.applied', 'user.created', 'user.credentials_changed', 'user.permissions_changed'])->count();
        $reveals = $audit(['crew.pii_revealed'])->select('actor_user_id', DB::raw('count(*) as n'))->groupBy('actor_user_id')
            ->orderByDesc('n')->limit(10)->get()->map(fn ($r) => ['userId' => $r->actor_user_id, 'count' => (int) $r->n])->all();
        $assist = DB::table('field_assist_sessions')->whereBetween('issued_at', [$from, $now])
            ->select('supervisor_user_id', DB::raw('count(*) as n'))->groupBy('supervisor_user_id')->get()
            ->map(fn ($r) => ['userId' => $r->supervisor_user_id, 'count' => (int) $r->n])->all();
        $alerts = DB::table('security_alerts')->whereBetween('created_at', [$from, $now])
            ->select('rule', DB::raw('count(*) as n'))->groupBy('rule')->orderBy('rule')->pluck('n', 'rule')->map(fn ($n) => (int) $n)->all();

        $active = fn ($q) => $q->whereNull('roles.retired_at');

        return [
            'from' => $from->toIso8601String(),
            'to' => $now->toIso8601String(),
            'privilegedChanges' => $privileged,
            'piiReveals' => ['total' => array_sum(array_column($reveals, 'count')), 'topUsers' => $reveals],
            'discards' => $audit(['field.event_discarded'])->count(),
            'assistWipes' => $audit(['field.queue_wiped_by_assist'])->count(),
            'assistSessions' => ['total' => array_sum(array_column($assist, 'count')), 'bySupervisor' => $assist],
            'disputes' => $audit(['field.event_disputed'])->count(),
            'roleAnomalies' => [
                'distAdminAndSupervisor' => User::query()->where('is_active', true)
                    ->whereHas('roles', fn ($q) => $active($q)->where('code', Role::DIST_ADMIN))
                    ->whereHas('roles', fn ($q) => $active($q)->where('code', Role::SUPERVISOR))->count(),
                'activeWithoutRole' => User::query()->where('is_active', true)->whereDoesntHave('roles', $active)->count(),
                'newUsers' => $audit(['user.created'])->count(),
            ],
            'alertsByRule' => $alerts,
        ];
    }

    /** Builds the report, tells every Manager in-app and writes it to the security log. Returns the report. */
    public function send(?CarbonImmutable $now = null): array
    {
        $report = $this->build($now);
        $period = CarbonImmutable::parse($report['from'])->format('d/m').'–'.CarbonImmutable::parse($report['to'])->format('d/m/Y');
        $summary = sprintf('%s: %d perubahan hak akses, %d buka KTP/SIM, %d kejadian dibuang, %d sesi bantuan, %d anomali peran, %d alert',
            $period, $report['privilegedChanges'], $report['piiReveals']['total'], $report['discards'], $report['assistSessions']['total'],
            $report['roleAnomalies']['distAdminAndSupervisor'] + $report['roleAnomalies']['activeWithoutRole'], array_sum($report['alertsByRule']));

        Log::channel('security')->info('security.weekly_report', ['event' => 'security.weekly_report'] + $report);
        $report['notified'] = $this->notifier->toRoles('security.weekly_report', ['code' => $summary, 'report' => $report], [Role::MANAGER]);

        return $report;
    }
}
