<?php

namespace App\Domain\Locations\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Locations\Enums\LocationSource;
use App\Domain\Locations\Enums\LocationType;
use App\Domain\Locations\Models\Location;
use App\Domain\Shared\Services\CodeSequence;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * `POST /locations/migrate-from-requests` (API-SPEC 5.4a, Super Admin, one time): a location for every distinct
 * normalised name+address of the free-text stops that has none yet.
 *
 * Relation to migration 013 and `dms:migration-013-rollback` (T-041), deliberately not duplicated:
 * - Same identity: `migration_key` is migration 013's key (LocationKey equals 013's `keyFor`; a test keeps them equal).
 *   A place 013 already made is found by that key and left alone, so the tool never doubles 013's rows and a later
 *   013 re-run links stops to the tool's rows instead of creating others.
 * - Create only: the tool does NOT link stops and writes no `data_migration_log` rows. Linking and its undo stay
 *   013's job (`linkStops`, the rollback command). The rollback only deletes locations named in 013's own log, so
 *   tool rows are never swept away by it, and 013's `down()` guard is unaffected.
 * - Own code prefix `LOC-T` (never `LOC-M`, T-041 security F8); never touches the `LOC-M` sequence.
 * - Contact name and phone of a stop are NOT copied (Q-S7-3: retention of one requester's contact as shared master
 *   data is undecided); coordinates are copied only when in range; time windows are per request and are not copied.
 * - Idempotent: unique key plus insert-or-ignore, so a second run (or a concurrent one) creates nothing.
 */
class LocationMigrationTool
{
    /** Rows per statement (SQLite allows 999 bind variables). */
    private const CHUNK = 100;

    /** Created codes listed in the audit row. */
    private const AUDIT_CODE_CAP = 500;

    public function __construct(private readonly CodeSequence $codes) {}

    /**
     * @return array{distinct: int, existing: int, created: int, dryRun: bool}
     */
    public function run(bool $dryRun = false): array
    {
        $groups = $this->groups();
        $keys = array_keys($groups);
        $existing = [];
        foreach (array_chunk($keys, self::CHUNK) as $chunk) {
            foreach (DB::table('locations')->whereIn('migration_key', $chunk)->pluck('id', 'migration_key') as $key => $id) {
                $existing[$key] = $id;
            }
        }
        $missing = array_values(array_diff($keys, array_keys($existing)));
        $report = ['distinct' => count($keys), 'existing' => count($existing), 'created' => 0, 'dryRun' => $dryRun];
        if ($dryRun) {
            $report['created'] = count($missing);

            return $report;
        }

        $codes = [];
        $report['created'] = DB::transaction(function () use ($missing, $groups, &$codes) {
            $created = 0;
            $now = now();
            foreach (array_chunk($missing, self::CHUNK) as $chunk) {
                $rows = [];
                foreach ($chunk as $key) {
                    $stop = $groups[$key];
                    $codes[] = $code = $this->codes->next('LOC-T');
                    $rows[] = [
                        'id' => (string) Str::uuid(),
                        'code' => $code,
                        'name' => mb_substr(LocationKey::tidy($stop->location_name), 0, 200),
                        'type' => LocationType::Other->value,
                        'address' => trim((string) $stop->address),
                        'latitude' => $this->inRange($stop->lat, 90),
                        'longitude' => $this->inRange($stop->lng, 180),
                        'is_active' => true,
                        'source' => LocationSource::Migration->value,
                        'migration_key' => $key,
                        'created_by' => auth()->id(),
                        'updated_by' => auth()->id(),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                $created += DB::table('locations')->insertOrIgnore($rows);
            }

            // Same transaction as the rows (SECURITY-PLAN 8.2); codes capped so the row stays small.
            AuditLogger::record('location.migrated_from_requests', new Location, null, [
                'distinct' => count($groups), 'existing' => count($groups) - count($missing), 'created' => $created,
                'codes' => array_slice($codes, 0, self::AUDIT_CODE_CAP), 'codes_truncated' => count($codes) > self::AUDIT_CODE_CAP,
            ]);

            return $created;
        });

        return $report;
    }

    /**
     * Latest stop (by created_at, seq, id) of every normalised name+address that has no location link and no
     * location of that key yet is decided by the caller; here only unlinked stops are grouped.
     *
     * @return array<string, object> key => latest stop row (name, address, lat, lng)
     */
    private function groups(): array
    {
        $groups = [];
        $query = DB::table('request_locations')->whereNull('location_id')
            ->select(['id', 'location_name', 'address', 'lat', 'lng', 'created_at', 'seq'])
            ->orderByRaw('(created_at IS NOT NULL)')->orderBy('created_at')->orderBy('seq')->orderBy('id');
        foreach ($query->cursor() as $stop) {
            if (trim((string) $stop->location_name) === '') {
                continue;
            }
            $groups[LocationKey::for($stop->location_name, $stop->address)] = $stop; // later rows overwrite: latest wins
        }

        return $groups;
    }

    private function inRange(mixed $value, int $limit): mixed
    {
        return $value !== null && abs((float) $value) <= $limit ? $value : null;
    }
}
