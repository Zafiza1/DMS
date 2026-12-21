<?php

namespace App\Domain\Security\Alerts;

use App\Domain\Identity\Models\Role;
use App\Domain\Integrations\Erp\Sync\ErpStatusReport;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The 14 rules of SECURITY-PLAN §8.3 (T-084, PC-06, SR-74). Each method returns what it finds at `$now`; the engine
 * stores and de-duplicates. Most rules read `audit_logs` by action over the last hour (the engine runs every 5 min, so
 * a missed run or two loses nothing; event findings are keyed by the audit row, so overlap is harmless).
 *
 * Recorded-only rules (`notify: false`) were already told inline: AL-01/AL-02/AL-14 new user via
 * AdminNotifier::notifyOversight, AL-05/AL-06 via the vehicle notifications, AL-07 risky wipes via
 * `field.queue_wiped_with_exceptions`, AL-09 via the ERP banner. Their rows still feed the weekly report.
 */
class AlertRules
{
    public const LOOKBACK_MINUTES = 60;

    public const PRIVILEGED = [Role::SUPER_ADMIN, Role::MANAGER];

    /** Dangerous goods for AL-07 "Manager if hazardous cargo": B3 and both gas classes (ADR class 2). */
    public const HAZARDOUS_CARGO = ['hazardous', 'pressurized_gas', 'liquid_gas'];

    /** Append-only tables of migration 021: each must keep its UPDATE and DELETE guard (AL-13). */
    public const APPEND_ONLY = [
        'audit_logs', 'plan_versions', 'field_events', 'field_event_discards', 'erp_sync_run_items', 'request_approvals',
        'user_role_snapshots', 'user_status_snapshots', 'role_permission_snapshots', 'trip_checklists',
        'trip_checklist_results', 'trip_check_ins',
    ];

    public const ERP_ANOMALY_ITEMS = ['CHANGED_AT_IN_FUTURE'];

    /** Run-level codes (`erp_sync_runs.error_code`); a refused target is the `erp.target_refused` audit row. */
    public const ERP_ANOMALY_RUNS = ['ERP_AUTH_FAILED', 'ERP_ORDER_VIOLATION'];

    /** High-water mark: after an outage the next run looks back to the last run, at most a day (review T084-04). */
    public const LAST_RUN_KEY = 'security:alerts-last-run';

    public const MAX_LOOKBACK_MINUTES = 1440;

    private int $lookback = self::LOOKBACK_MINUTES;

    public function __construct(private readonly ErpStatusReport $erpStatus) {}

    /** Set by the engine before a run: minutes since the last completed run, between 60 and 1440. */
    public function useLookback(int $minutes): void
    {
        $this->lookback = max(self::LOOKBACK_MINUTES, min(self::MAX_LOOKBACK_MINUTES, $minutes));
    }

    public function lookback(): int
    {
        return $this->lookback;
    }

    /** @return array<string, callable(CarbonImmutable): list<Finding>> */
    public function all(): array
    {
        return [
            'AL-01' => $this->al01(...), 'AL-02' => $this->al02(...), 'AL-03' => $this->al03(...), 'AL-04' => $this->al04(...),
            'AL-05' => $this->al05(...), 'AL-06' => $this->al06(...), 'AL-07' => $this->al07(...), 'AL-08' => $this->al08(...),
            'AL-09' => $this->al09(...), 'AL-10' => $this->al10(...), 'AL-11' => $this->al11(...), 'AL-12' => $this->al12(...),
            'AL-13' => $this->al13(...), 'AL-14' => $this->al14(...),
        ];
    }

    /** AL-01 Privileged role change: any requested or applied change that adds or removes super_admin/manager. */
    public function al01(CarbonImmutable $now): array
    {
        $out = [];
        foreach ($this->audits(['role.change_requested', 'role.applied', 'user.created'], $now) as $a) {
            $roles = $a->action === 'user.created'
                ? [(string) ($a->after['role'] ?? '')]
                : array_merge((array) ($a->after['addRoles'] ?? []), (array) ($a->after['removeRoles'] ?? []));
            $hit = array_values(array_intersect($roles, self::PRIVILEGED));
            if ($hit === []) {
                continue;
            }
            $target = $a->action === 'user.created' ? $a->entity_id : ($a->after['targetUserId'] ?? null);
            $out[] = $this->event('AL-01', $a, 'Perubahan peran istimewa ('.implode(', ', $hit).')', self::PRIVILEGED,
                ['action' => $a->action, 'roles' => $hit, 'status' => $a->after['status'] ?? null], 'user', $target, notify: false);
        }

        return $out;
    }

    /** AL-02 Credential change of a privileged user (applied). */
    public function al02(CarbonImmutable $now): array
    {
        $rows = $this->audits(['user.credentials_changed'], $now);
        $privileged = $this->privilegedUserIds($rows->pluck('entity_id')->filter()->unique()->values()->all());

        return $rows->filter(fn ($a) => in_array($a->entity_id, $privileged, true))
            ->map(fn ($a) => $this->event('AL-02', $a, 'Kredensial pengguna istimewa diubah', self::PRIVILEGED,
                ['fields' => (array) ($a->after['fields'] ?? [])], 'user', $a->entity_id, notify: false))
            ->values()->all();
    }

    /** AL-03 Brute force: >= 10 failed logins for one user or >= 30 per IP in 10 minutes. */
    public function al03(CarbonImmutable $now): array
    {
        $rows = $this->audits(['auth.login_failed'], $now, 10);
        $out = [];
        foreach ($rows->whereNotNull('entity_id')->groupBy('entity_id') as $userId => $group) {
            if ($group->count() >= 10) {
                $out[] = new Finding('AL-03', "user:{$userId}", "{$group->count()} login gagal untuk satu akun dalam 10 menit", [Role::SUPER_ADMIN],
                    $now->startOfHour(), 'critical', ['count' => $group->count()], 'user', (string) $userId);
            }
        }
        foreach ($rows->whereNotNull('ip')->groupBy('ip') as $ip => $group) {
            if ($group->count() >= 30) {
                $out[] = new Finding('AL-03', "ip:{$ip}", "{$group->count()} login gagal dari satu alamat IP dalam 10 menit", [Role::SUPER_ADMIN],
                    $now->startOfHour(), 'critical', ['count' => $group->count(), 'ip' => (string) $ip]);
            }
        }

        return $out;
    }

    /** AL-04 Device mismatch: >= 3 per user per day (one alert per user per day). */
    public function al04(CarbonImmutable $now): array
    {
        $since = (int) floor($now->diffInMinutes($now->startOfDay(), true)) + 1;
        $out = [];
        foreach ($this->audits(['auth.device_mismatch'], $now, $since)->whereNotNull('entity_id')->groupBy('entity_id') as $userId => $group) {
            if ($group->count() >= 3) {
                $out[] = new Finding('AL-04', "user:{$userId}", "{$group->count()} kali perangkat tidak cocok hari ini", [Role::SUPERVISOR, Role::SUPER_ADMIN],
                    $now->startOfDay(), 'warning', ['count' => $group->count()], 'user', (string) $userId);
            }
        }

        return $out;
    }

    /** AL-05 Expiry edit near a trip: vehicle (told inline as EXPIRY_EDIT_NEAR_TRIP) and driver SIM (told here). */
    public function al05(CarbonImmutable $now): array
    {
        return $this->audits(['vehicle.expiry_edited', 'crew.updated'], $now)->filter(fn ($a) => (bool) ($a->after['near_trip'] ?? false))
            ->map(fn ($a) => $a->action === 'crew.updated'
                ? $this->event('AL-05', $a, 'Masa berlaku SIM kru diubah dekat jadwal trip', [Role::MANAGER], [], 'crew_member', $a->entity_id)
                : $this->event('AL-05', $a, 'Masa berlaku dokumen kendaraan diubah dekat jadwal trip', [Role::MANAGER],
                    [], 'vehicle', $a->entity_id, notify: false))
            ->values()->all();
    }

    /** AL-06 Downtime cleared (each; told inline). */
    public function al06(CarbonImmutable $now): array
    {
        return $this->audits(['vehicle.downtime_cleared'], $now)
            ->map(fn ($a) => $this->event('AL-06', $a, 'Downtime kendaraan dicabut', [Role::MANAGER], [], 'vehicle', $a->entity_id, notify: false))
            ->values()->all();
    }

    /** AL-07 Discards: any discarded field event (Supervisor; Manager too for dangerous goods); assist wipes recorded. */
    public function al07(CarbonImmutable $now): array
    {
        $out = [];
        // One finding per trip and hour with a count: a wipe or forced logout discards a whole queue at once (T084-05).
        $groups = $this->audits(['field.event_discarded'], $now)
            ->groupBy(fn ($a) => ((string) ($a->after['trip'] ?? '')).'|'.CarbonImmutable::parse($a->created_at)->startOfHour()->toIso8601String());
        foreach ($groups as $group) {
            $first = $group->first();
            $trip = (string) ($first->after['trip'] ?? '');
            $hazardous = $trip !== '' && $this->tripCarriesHazardousCargo($trip);
            $out[] = new Finding('AL-07', "trip:{$trip}", "{$group->count()} kejadian lapangan dibuang (trip {$trip})",
                $hazardous ? [Role::SUPERVISOR, Role::MANAGER] : [Role::SUPERVISOR],
                CarbonImmutable::parse($first->created_at)->startOfHour(), 'warning',
                ['trip' => $trip, 'count' => $group->count(), 'types' => $group->pluck('after.type')->filter()->unique()->values()->all(),
                    'reasons' => $group->pluck('after.reason')->filter()->unique()->values()->all(), 'hazardous' => $hazardous, 'auditId' => $first->id],
                'field_event_discard', $first->entity_id === null ? null : (string) $first->entity_id);
        }
        foreach ($this->audits(['field.queue_wiped_by_assist'], $now) as $a) {
            $out[] = $this->event('AL-07', $a, 'Antrean perangkat sopir dikosongkan lewat bantuan Supervisor', [Role::MANAGER],
                ['count' => $a->after['count'] ?? null], 'field_assist_session', $a->entity_id, notify: false);
        }

        return $out;
    }

    /** AL-08 PII reveals: more than 20 per user per hour (the revealer writes `crew.pii_reveal_alert` at 21). */
    public function al08(CarbonImmutable $now): array
    {
        return $this->audits(['crew.pii_reveal_alert'], $now)
            ->map(fn ($a) => new Finding('AL-08', 'user:'.$a->actor_user_id, 'Lebih dari 20 kali membuka KTP/SIM kru dalam satu jam', [Role::SUPER_ADMIN, Role::MANAGER],
                CarbonImmutable::parse($a->created_at)->startOfHour(), 'warning', ['count' => $a->after['count'] ?? null, 'auditId' => $a->id], 'user', $a->actor_user_id))
            ->values()->all();
    }

    /** AL-09 ERP failures: the status banner (failed/partial run, quarantine, no success for 2 h). Shown as the banner. */
    public function al09(CarbonImmutable $now): array
    {
        $status = $this->erpStatus->build();
        if (($status['banner'] ?? null) === null) {
            return [];
        }

        return [new Finding('AL-09', 'erp-banner', (string) $status['banner']['message'], [Role::DIST_ADMIN, Role::MANAGER], $now->startOfHour(), 'warning',
            ['quarantined' => $status['quarantined'] ?? 0, 'lastRunStatus' => $status['lastRun']['status'] ?? null], notify: false)];
    }

    /** AL-10 ERP anomaly: order violation, change time in the future, authentication failure, host refused. */
    public function al10(CarbonImmutable $now): array
    {
        $since = $now->subMinutes($this->lookback);
        $out = [];
        $items = DB::table('erp_sync_run_items')->whereIn('reason_code', self::ERP_ANOMALY_ITEMS)->where('created_at', '>=', $since)
            ->select('run_id', 'reason_code', DB::raw('count(*) as n'))->groupBy('run_id', 'reason_code')->get();
        foreach ($items as $i) {
            $out[] = new Finding('AL-10', "run:{$i->run_id}:{$i->reason_code}", "Anomali data ERP ({$i->reason_code})", [Role::SUPER_ADMIN],
                $now->startOfHour(), 'warning', ['runId' => $i->run_id, 'code' => $i->reason_code, 'count' => (int) $i->n], 'erp_sync_run', $i->run_id);
        }
        $runs = DB::table('erp_sync_runs')->whereIn('error_code', self::ERP_ANOMALY_RUNS)->where('finished_at', '>=', $since)->get(['id', 'error_code']);
        foreach ($runs as $r) {
            $out[] = new Finding('AL-10', "run:{$r->id}", "Sinkronisasi ERP ditolak ({$r->error_code})", [Role::SUPER_ADMIN],
                $now->startOfHour(), 'critical', ['runId' => $r->id, 'code' => $r->error_code], 'erp_sync_run', $r->id);
        }
        foreach ($this->audits(['erp.target_refused'], $now) as $a) {
            $out[] = $this->event('AL-10', $a, 'Alamat ERP ditolak pengaman koneksi ('.($a->after['reason'] ?? '-').')', [Role::SUPER_ADMIN],
                ['code' => $a->after['reason'] ?? null], 'erp_connection', $a->entity_id);
        }

        return $out;
    }

    /** AL-11 Mock ERP driver in production (one alert a day). */
    public function al11(CarbonImmutable $now): array
    {
        if (! app()->isProduction() || config('erp.driver') !== 'mock') {
            return [];
        }

        return [new Finding('AL-11', 'erp-mock', 'Driver ERP tiruan (mock) aktif di production', [Role::SUPER_ADMIN], $now->startOfDay(), 'critical')];
    }

    /** AL-12 Assist abuse: > 5 assist sessions per Supervisor per week, or a driver disputes assist data. */
    public function al12(CarbonImmutable $now): array
    {
        $out = [];
        $sessions = DB::table('field_assist_sessions')->where('issued_at', '>=', $now->subDays(7))
            ->select('supervisor_user_id', DB::raw('count(*) as n'))->groupBy('supervisor_user_id')->get();
        foreach ($sessions as $s) {
            if ((int) $s->n > 5) {
                $out[] = new Finding('AL-12', "supervisor:{$s->supervisor_user_id}", "{$s->n} sesi bantuan Supervisor dalam 7 hari", [Role::MANAGER],
                    $now->startOfWeek(), 'warning', ['count' => (int) $s->n], 'user', $s->supervisor_user_id);
            }
        }
        foreach ($this->audits(['field.event_disputed'], $now) as $a) {
            // Told inline by FieldEventReviewService (Supervisors and Managers): recorded for the weekly report only.
            $out[] = $this->event('AL-12', $a, 'Sopir membantah data yang dikirim lewat bantuan Supervisor', [Role::MANAGER], [], 'field_event_review', $a->entity_id, notify: false);
        }

        return $out;
    }

    /** AL-13 Audit integrity: a guard trigger is missing or disabled, or something tried to change the trail. */
    public function al13(CarbonImmutable $now): array
    {
        $out = [];
        foreach ($this->missingTrailGuards() as $trigger) {
            $out[] = new Finding('AL-13', "trigger:{$trigger}", "Pelindung jejak audit hilang atau nonaktif ({$trigger})", [Role::SUPER_ADMIN],
                $now->startOfDay(), 'critical', ['trigger' => $trigger]);
        }
        $violations = IntegrityViolations::pull();
        if ($violations > 0) {
            $out[] = new Finding('AL-13', 'violations', "{$violations} upaya mengubah atau menghapus data yang dilindungi", [Role::SUPER_ADMIN],
                $now->startOfHour(), 'critical', ['count' => $violations]);
        }

        return $out;
    }

    /** AL-14 Role anomalies: dist_admin + supervisor on one user, an active user without a role; new users recorded. */
    public function al14(CarbonImmutable $now): array
    {
        $out = [];
        $active = fn ($q) => $q->whereNull('roles.retired_at');
        $combo = User::query()->where('is_active', true)
            ->whereHas('roles', fn ($q) => $active($q)->where('code', Role::DIST_ADMIN))
            ->whereHas('roles', fn ($q) => $active($q)->where('code', Role::SUPERVISOR))->pluck('id');
        foreach ($combo as $id) {
            // State checks: once a week per user while it persists, not every day (T084-05).
            $out[] = new Finding('AL-14', "combo:{$id}", 'Satu pengguna memegang peran Admin Distribusi dan Supervisor', [Role::MANAGER],
                $now->startOfWeek(), 'warning', [], 'user', $id);
        }
        $noRole = User::query()->where('is_active', true)->whereDoesntHave('roles', $active)->pluck('id');
        foreach ($noRole as $id) {
            $out[] = new Finding('AL-14', "norole:{$id}", 'Pengguna aktif tanpa peran aktif', [Role::MANAGER], $now->startOfWeek(), 'info', [], 'user', $id);
        }
        foreach ($this->audits(['user.created'], $now) as $a) {
            $out[] = $this->event('AL-14', $a, 'Pengguna baru dengan peran '.($a->after['role'] ?? '-'), [Role::MANAGER],
                ['role' => $a->after['role'] ?? null], 'user', $a->entity_id, notify: false);
        }

        return $out;
    }

    // --- helpers ------------------------------------------------------------------------------------------------

    /** @return Collection<int, object> audit rows with `after` decoded */
    private function audits(array $actions, CarbonImmutable $now, ?int $minutes = null): Collection
    {
        return DB::table('audit_logs')->whereIn('action', $actions)->where('created_at', '>=', $now->subMinutes($minutes ?? $this->lookback))
            ->where('created_at', '<=', $now)->orderBy('created_at')->orderBy('id')
            ->get(['id', 'actor_user_id', 'action', 'entity_type', 'entity_id', 'after', 'ip', 'created_at'])
            ->each(function ($row) {
                $row->after = is_string($row->after) ? (json_decode($row->after, true) ?: []) : (array) ($row->after ?? []);
            });
    }

    /** An event finding: keyed by the audit row, windowed by its hour. */
    private function event(string $rule, object $a, string $summary, array $recipients, array $details, ?string $subjectType, ?string $subjectId, bool $notify = true): Finding
    {
        return new Finding($rule, 'audit:'.$a->id, $summary, $recipients, CarbonImmutable::parse($a->created_at)->startOfHour(), 'warning',
            $details + ['auditId' => $a->id], $subjectType, $subjectId === null ? null : (string) $subjectId, $notify);
    }

    /** @param list<string> $ids  @return list<string> */
    private function privilegedUserIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return User::query()->whereIn('id', $ids)->where(fn ($q) => $q->where('is_primary_super_admin', true)
            ->orWhereHas('roles', fn ($r) => $r->whereIn('code', self::PRIVILEGED)->whereNull('roles.retired_at')))
            ->pluck('id')->map(fn ($id) => (string) $id)->all();
    }

    private function tripCarriesHazardousCargo(string $tripCode): bool
    {
        return DB::table('trips')->join('trip_jobs', 'trip_jobs.trip_id', '=', 'trips.id')
            ->join('request_items', 'request_items.distribution_request_id', '=', 'trip_jobs.distribution_request_id')
            ->where('trips.code', $tripCode)->whereIn('request_items.cargo_class', self::HAZARDOUS_CARGO)->exists();
    }

    /** @return list<string> guard triggers of the append-only tables that are missing or disabled */
    private function missingTrailGuards(): array
    {
        $expected = [];
        foreach (self::APPEND_ONLY as $table) {
            $expected[] = "dms_{$table}_update";
            $expected[] = "dms_{$table}_delete";
        }
        $present = match (DB::getDriverName()) {
            'pgsql' => collect(DB::select("SELECT tgname FROM pg_trigger WHERE NOT tgisinternal AND tgenabled <> 'D'"))->pluck('tgname')->all(),
            'sqlite' => collect(DB::select("SELECT name FROM sqlite_master WHERE type = 'trigger'"))->pluck('name')->all(),
            default => $expected,
        };

        return array_values(array_diff($expected, $present));
    }
}
