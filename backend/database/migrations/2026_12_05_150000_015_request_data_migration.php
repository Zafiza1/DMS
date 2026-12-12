<?php

use App\Support\OperatorIdentity;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Migration 015 (T-042, CR-0001 section 3a, DATABASE-SCHEMA section 13.2): data only, no schema change.
 *
 * Three rules over `distribution_requests`, applied in one transaction and in chunks of CHUNK rows by id:
 *  1. status `submitted` -> `in_review` (department approval removed).
 *  2. `is_emergency = true` (and `urgent_reason` still NULL) -> `priority = 'urgent'`; `urgent_reason` is the
 *     trimmed `emergency_reason` when it has at least MIN_REASON characters, else REASON_PREFIX + the trimmed
 *     text, or REASON_EMERGENCY_BLANK when there is none; cut to MAX_REASON characters (the full original stays
 *     in the log). `requested_priority`, `is_emergency` and `emergency_reason` are not touched.
 *  3. legacy `priority = 'urgent'` with no `urgent_reason` and a status other than closed/cancelled/rejected
 *     -> REASON_URGENT_BLANK (not in the CR; DATABASE-SCHEMA OQ-S6-1). Without it every existing urgent request
 *     would fail URGENT_REASON_REQUIRED at its next edit, submit or validate.
 * The three texts above are constants on purpose: they are the only user-visible strings of this migration.
 *
 * Every changed field is written to `data_migration_log` (fields `status`, `priority`, `urgent_reason`,
 * `urgent_reason_legacy`; old and new value as JSON) before the row changes, and every changed request gets ONE
 * `audit_logs` row `request.migrated` (field names and statuses only, never reason text). The log holds request
 * fields, including the original emergency reason, and is classified like the request (DATABASE-SCHEMA 13).
 *
 * Idempotent: the rules are state based (only rows still matching are touched), so a second run changes nothing
 * and a run after a rollback migrates the restored rows again (their rolled-back log rows are revived; a live log
 * row keeps its original old_value). Outside the local and testing environments the data step refuses unless the app is in maintenance mode.
 *
 * ROLLBACK: the data undo is the procedure `php artisan dms:migration-015-rollback --reason="..."` (maintenance
 * mode, audited): it restores only what is still unchanged, lists the rest and stamps `rolled_back_at` on every
 * log row. down() only guards: it throws, changing nothing, while live 015 log rows exist, so the log can never
 * be orphaned (and 010 cannot be rolled back over it). Order: procedure, then migrate:rollback.
 */
return new class extends Migration
{
    public const NAME = '015_request_data_migration';

    public const ENTITY = 'distribution_request';

    public const AUDIT_NOTE = 'migrated: dept approval removed';

    public const REASON_PREFIX = '[migrasi] ';

    public const REASON_EMERGENCY_BLANK = '[migrasi] emergency tanpa alasan';

    public const REASON_URGENT_BLANK = '[migrasi] urgent tanpa alasan';

    public const MIN_REASON = 10;

    public const MAX_REASON = 500;

    public const TERMINAL = ['closed', 'cancelled', 'rejected'];

    /** Requests per chunk; log inserts are cut again below the SQLite bind limit. Tests cross it. */
    private const CHUNK = 200;

    public function up(): void
    {
        $this->migrate();
    }

    /** The urgent_reason a legacy emergency request gets. */
    public static function emergencyReason(?string $original): string
    {
        $text = trim((string) $original);
        if ($text === '') {
            return self::REASON_EMERGENCY_BLANK;
        }
        $reason = mb_strlen($text) >= self::MIN_REASON ? $text : self::REASON_PREFIX.$text;
        // The cut can leave mostly blanks (the PostgreSQL CHECK counts the trimmed text): re-trim, and fall back to the prefix.
        $cut = trim(mb_substr($reason, 0, self::MAX_REASON));
        if (mb_strlen($cut) < self::MIN_REASON) {
            $cut = trim(mb_substr(self::REASON_PREFIX.$cut, 0, self::MAX_REASON));
        }

        return $cut;
    }

    private function candidates()
    {
        return DB::table('distribution_requests')->where(function ($q) {
            $q->where('status', 'submitted')
                ->orWhere(fn ($q) => $q->where('is_emergency', true)->whereNull('urgent_reason'))
                ->orWhere(fn ($q) => $q->where('priority', 'urgent')->whereNull('urgent_reason')->whereNotIn('status', self::TERMINAL));
        });
    }

    /**
     * Applies the three rules. Idempotent.
     *
     * @return array{requests: int, status: int, emergency: int, legacy_urgent: int}
     */
    public function migrate(): array
    {
        if (! Schema::hasColumn('distribution_requests', 'urgent_reason')) {
            throw new RuntimeException('Migration 015 needs distribution_requests.urgent_reason (migration 014).');
        }

        return DB::transaction(function () {
            $counts = ['requests' => 0, 'status' => 0, 'emergency' => 0, 'legacy_urgent' => 0];
            if (! $this->candidates()->exists()) {
                return $counts;
            }
            if (! app()->environment(['local', 'testing']) && ! app()->isDownForMaintenance()) {
                throw new RuntimeException('Migration 015 refused: requests need migrating but the application is not in maintenance mode (php artisan down first).');
            }

            $pg = DB::getDriverName() === 'pgsql';
            $last = null;
            while (true) {
                $query = $this->candidates()
                    ->select('id', 'status', 'priority', 'is_emergency', 'emergency_reason', 'urgent_reason')
                    ->orderBy('id')->limit(self::CHUNK);
                if ($last !== null) {
                    $query->where('id', '>', $last);
                }
                $rows = $pg ? $query->lockForUpdate()->get() : $query->get();
                if ($rows->isEmpty()) {
                    break;
                }
                $last = $rows->last()->id;
                $this->applyChunk($rows, $counts);
            }

            // One run-level row: who ran it, where, as which database user, how much (no request data).
            DB::table('audit_logs')->insert([
                'id' => (string) Str::uuid(), 'actor_user_id' => null, 'action' => 'migration.015.run',
                'entity_type' => 'data_migration_log', 'entity_id' => null, 'before' => null,
                'after' => json_encode($counts + [
                    'operator' => OperatorIdentity::name(), 'host' => gethostname() ?: 'unknown', 'env' => app()->environment(),
                    'maintenance' => app()->isDownForMaintenance(), 'db_user' => $pg ? DB::selectOne('select current_user as u')->u : null,
                ]),
                'created_at' => now(),
            ]);

            return $counts;
        });
    }

    /** @param  Collection<int, object>  $rows */
    private function applyChunk($rows, array &$counts): void
    {
        $now = now();
        $logs = [];
        $audits = [];
        $statusIds = [];
        $emergency = [];
        $legacyIds = [];

        foreach ($rows as $row) {
            $before = [];
            $after = [];
            if ($row->status === 'submitted') {
                $statusIds[] = $row->id;
                $logs[] = [$row->id, 'status', ['status' => 'submitted'], ['status' => 'in_review']];
                $before['status'] = 'submitted';
                $after['status'] = 'in_review';
                $after['note'] = self::AUDIT_NOTE;
            }
            if ($row->is_emergency && $row->urgent_reason === null) {
                $reason = self::emergencyReason($row->emergency_reason);
                $emergency[$row->id] = ['reason' => $reason, 'priority' => $row->priority];
                $logs[] = [$row->id, 'priority', ['priority' => $row->priority], ['priority' => 'urgent']];
                $logs[] = [$row->id, 'urgent_reason', ['emergency_reason' => $row->emergency_reason], ['urgent_reason' => $reason]];
                $before['priority'] = $row->priority;
                $after['priority'] = 'urgent';
                $after['urgent_reason'] = 'set from emergency_reason';
            } elseif ($row->priority === 'urgent' && $row->urgent_reason === null && ! in_array($row->status, self::TERMINAL, true)) {
                $legacyIds[] = $row->id;
                $logs[] = [$row->id, 'urgent_reason_legacy', ['urgent_reason' => null], ['urgent_reason' => self::REASON_URGENT_BLANK]];
                $after['urgent_reason'] = 'placeholder set';
            }
            if ($after !== []) {
                $audits[] = [$row->id, $before, $after];
            }
        }

        // Log first (same transaction), then the conditional updates; a short update fails the whole run.
        $this->writeLog($logs, $now);

        if ($statusIds !== []) {
            $done = DB::table('distribution_requests')->whereIn('id', $statusIds)->where('status', 'submitted')->update(['status' => 'in_review']);
            $this->expect($done, count($statusIds), 'status');
            $counts['status'] += $done;
        }
        foreach ($emergency as $id => $change) {
            $done = DB::table('distribution_requests')->where('id', $id)->where('is_emergency', true)->whereNull('urgent_reason')
                ->update(['priority' => 'urgent', 'urgent_reason' => $change['reason']]);
            $this->expect($done, 1, 'emergency');
            $counts['emergency'] += $done;
        }
        if ($legacyIds !== []) {
            $done = DB::table('distribution_requests')->whereIn('id', $legacyIds)->where('priority', 'urgent')->whereNull('urgent_reason')
                ->whereNotIn('status', self::TERMINAL)->update(['urgent_reason' => self::REASON_URGENT_BLANK]);
            $this->expect($done, count($legacyIds), 'legacy urgent');
            $counts['legacy_urgent'] += $done;
        }

        foreach (array_chunk($audits, 100) as $chunk) {
            DB::table('audit_logs')->insert(array_map(fn (array $a) => [
                'id' => (string) Str::uuid(), 'actor_user_id' => null, 'action' => 'request.migrated',
                'entity_type' => self::ENTITY, 'entity_id' => $a[0],
                'before' => json_encode($a[1] === [] ? new stdClass : $a[1]), 'after' => json_encode($a[2]), 'created_at' => $now,
            ], $chunk));
        }
        $counts['requests'] += count($audits);
    }

    private function expect(int $done, int $expected, string $rule): void
    {
        if ($done !== $expected) {
            throw new RuntimeException("Migration 015 rule '{$rule}' changed {$done} of {$expected} rows (concurrent edit); nothing was applied.");
        }
    }

    /**
     * One log row per (request, field). A row rolled back earlier is revived with the new values; a live row keeps
     * its original old_value and only takes the new value.
     *
     * @param  list<array{string, string, array|null, array}>  $entries  [request id, field, old, new]
     */
    private function writeLog(array $entries, $now): void
    {
        if ($entries === []) {
            return;
        }
        $byField = [];
        foreach ($entries as [$id, $field, $old, $new]) {
            $byField[$field][$id] = [$old, $new];
        }

        foreach ($byField as $field => $items) {
            $existing = DB::table('data_migration_log')
                ->where(['migration' => self::NAME, 'entity_type' => self::ENTITY, 'field' => $field])
                ->whereIn('entity_id', array_keys($items))->pluck('rolled_back_at', 'entity_id');

            $insert = [];
            foreach ($items as $id => [$old, $new]) {
                if ($existing->has($id)) {
                    $values = ['new_value' => json_encode($new), 'migrated_at' => $now, 'rolled_back_at' => null];
                    if ($existing[$id] !== null) {
                        $values['old_value'] = json_encode($old);
                    }
                    DB::table('data_migration_log')->where(['migration' => self::NAME, 'entity_type' => self::ENTITY, 'field' => $field, 'entity_id' => $id])->update($values);

                    continue;
                }
                $insert[] = [
                    'id' => (string) Str::uuid(), 'migration' => self::NAME, 'entity_type' => self::ENTITY, 'entity_id' => $id,
                    'field' => $field, 'old_value' => json_encode($old), 'new_value' => json_encode($new),
                    'migrated_at' => $now, 'rolled_back_at' => null,
                ];
            }
            foreach (array_chunk($insert, 100) as $chunk) {
                DB::table('data_migration_log')->insert($chunk);
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('data_migration_log')) {
            return;
        }
        if (DB::table('data_migration_log')->where('migration', self::NAME)->whereNull('rolled_back_at')->exists()) {
            throw new RuntimeException('Migration 015 down refused: data_migration_log holds live 015 rows. Run `php artisan dms:migration-015-rollback` first.');
        }
    }
};
