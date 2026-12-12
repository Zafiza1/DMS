<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Migration 013 (T-041, DATABASE-SCHEMA sections 3a, 4 and 13.1): free-text request stops become `locations`.
 *
 * Schema: adds `request_locations.location_id` (nullable FK to locations, RESTRICT, indexed) when it is not
 * there yet. DATABASE-SCHEMA lists the column under 014, but this data step cannot link stops without it, so
 * 013 owns it (014 must skip it when present). Data: distinct normalised (name, address) of the stops with
 * `location_id IS NULL` become one location each (`source='migration'`, `type='other'`, code
 * `LOC-M-000001...` from `code_sequences`, `migration_key = sha256(lower(name) | lower(address))`). Contact,
 * time window and coordinates come from the latest stop of that key. Every linked stop gets a
 * `data_migration_log` row (field `location_id`, old NULL). A re-run changes nothing: the key is unique
 * (`insertOrIgnore`), only stops still NULL are linked, and log rows are insert-or-ignore. Stops whose name AND address are both
 * blank (empty, whitespace or NULL) are skipped (PO decision 2026-12-12): no location, no log row, `location_id` stays
 * NULL on every run. Different spellings
 * of one place (other than case and whitespace) stay separate locations; merging them is master-data work.
 *
 * ROLLBACK: the data undo is the procedure `php artisan dms:migration-013-rollback` (DATABASE-SCHEMA 13.1 and
 * 13.4: "via procedure"; it needs the log, and must decide per row what is safe to delete). down() follows
 * the house guard style: it only removes the column, and throws a RuntimeException (changing nothing) while
 * the log still holds live 013 rows or any stop still has a `location_id`, so it can never lose the link
 * data. Order: run the procedure, then `migrate:rollback`.
 */
return new class extends Migration
{
    public const NAME = '013_locations_from_request_stops';

    public const CODE_PREFIX = 'LOC-M';

    /** Rows per statement (SQLite allows 999 bind variables); tests cross it. */
    private const CHUNK = 100;

    public function up(): void
    {
        if (! Schema::hasColumn('request_locations', 'location_id')) {
            Schema::table('request_locations', function (Blueprint $table) {
                $table->foreignUuid('location_id')->nullable()->constrained('locations')->restrictOnDelete();
                $table->index('location_id');
            });
        }

        $this->linkStops();
    }

    /** Normalised dedupe key: trim, collapse whitespace, lowercase; sha256 of "name|address". */
    public static function keyFor(?string $name, ?string $address): string
    {
        $normalise = fn (?string $v): string => mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', (string) $v)));

        return hash('sha256', $normalise($name).'|'.$normalise($address));
    }

    /** Blank = NULL, empty or whitespace only. */
    public static function isBlank(?string $v): bool
    {
        return trim((string) preg_replace('/\s+/u', ' ', (string) $v)) === '';
    }

    /**
     * Creates the missing locations and links the unlinked stops. Idempotent.
     *
     * @return array{locations: int, stops: int} locations created and stops linked by this call
     */
    public function linkStops(): array
    {
        return DB::transaction(function () {
            // Oldest first, so the last stop of a group is the latest one.
            // NULL created_at sorts first on both engines (IS NOT NULL is 0 for NULL), so the order is deterministic.
            $query = DB::table('request_locations')->whereNull('location_id')
                ->orderByRaw('(created_at IS NOT NULL)')->orderBy('created_at')->orderBy('seq')->orderBy('id');
            $stops = DB::getDriverName() === 'pgsql' ? $query->lockForUpdate()->get() : $query->get();

            $groups = [];
            foreach ($stops as $stop) {
                // PO decision 2026-12-12: a stop with blank name AND blank address gets no location (stays NULL).
                if (self::isBlank($stop->location_name) && self::isBlank($stop->address)) {
                    continue;
                }
                $key = self::keyFor($stop->location_name, $stop->address);
                $groups[$key]['stop_ids'][] = $stop->id;
                $groups[$key]['latest'] = $stop;
            }
            if ($groups === []) {
                return ['locations' => 0, 'stops' => 0];
            }

            $existing = [];
            foreach (array_chunk(array_keys($groups), self::CHUNK) as $keys) {
                foreach (DB::table('locations')->whereIn('migration_key', $keys)->pluck('id', 'migration_key') as $key => $id) {
                    $existing[$key] = $id;
                }
            }

            $now = now();
            $created = 0;
            $rows = [];
            foreach ($groups as $key => $group) {
                if (isset($existing[$key])) {
                    continue;
                }
                $latest = $group['latest'];
                $rows[] = [
                    'id' => (string) Str::uuid(),
                    'code' => $this->nextCode(),
                    'name' => mb_substr(trim((string) preg_replace('/\s+/u', ' ', $latest->location_name)), 0, 200),
                    'type' => 'other',
                    'address' => trim((string) $latest->address),
                    'latitude' => $latest->lat,
                    'longitude' => $latest->lng,
                    'contact_name' => $latest->contact_name,
                    'contact_phone' => $latest->contact_phone,
                    'time_window_start' => $latest->time_window_start,
                    'time_window_end' => $latest->time_window_end,
                    'is_active' => true,
                    'source' => 'migration',
                    'migration_key' => $key,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            foreach (array_chunk($rows, self::CHUNK) as $chunk) {
                $created += DB::table('locations')->insertOrIgnore($chunk);
            }

            // Re-read the ids by key: covers keys another run inserted first.
            $ids = [];
            foreach (array_chunk(array_keys($groups), self::CHUNK) as $keys) {
                foreach (DB::table('locations')->whereIn('migration_key', $keys)->pluck('id', 'migration_key') as $key => $id) {
                    $ids[$key] = $id;
                }
            }

            $linked = 0;
            foreach ($groups as $key => $group) {
                if (! isset($ids[$key])) {
                    throw new RuntimeException("Migration 013 could not create or find the location for key {$key} (code collision with an existing location?).");
                }
                $locationId = $ids[$key];
                foreach (array_chunk($group['stop_ids'], self::CHUNK) as $stopIds) {
                    $linked += DB::table('request_locations')->whereIn('id', $stopIds)->whereNull('location_id')
                        ->update(['location_id' => $locationId]);
                    // Log only the stops this update really linked.
                    $this->logStops(DB::table('request_locations')->whereIn('id', $stopIds)->where('location_id', $locationId)->pluck('id')->all(), $locationId, $now);
                }
            }

            return ['locations' => $created, 'stops' => $linked];
        });
    }

    /** One log row per stop. A row rolled back earlier is revived (the stop is linked again). */
    private function logStops(array $stopIds, string $locationId, $now): void
    {
        if ($stopIds === []) {
            return;
        }
        $newValue = json_encode(['location_id' => $locationId]);
        $match = ['migration' => self::NAME, 'entity_type' => 'request_location', 'field' => 'location_id'];

        DB::table('data_migration_log')->where($match)->whereIn('entity_id', $stopIds)->whereNotNull('rolled_back_at')
            ->update(['new_value' => $newValue, 'migrated_at' => $now, 'rolled_back_at' => null]);

        DB::table('data_migration_log')->insertOrIgnore(array_map(fn (string $stopId) => $match + [
            'id' => (string) Str::uuid(),
            'entity_id' => $stopId,
            'old_value' => null,
            'new_value' => $newValue,
            'migrated_at' => $now,
            'rolled_back_at' => null,
        ], $stopIds));
    }

    /** Next LOC-M-nnnnnn from `code_sequences`; the surrounding transaction is the lock (DDL-time, no concurrent app). */
    private function nextCode(): string
    {
        $row = DB::table('code_sequences')->where('prefix', self::CODE_PREFIX)->lockForUpdate()->first();
        if ($row === null) {
            DB::table('code_sequences')->insert(['prefix' => self::CODE_PREFIX, 'last_value' => 1]);
            $next = 1;
        } else {
            $next = $row->last_value + 1;
            DB::table('code_sequences')->where('prefix', self::CODE_PREFIX)->update(['last_value' => $next]);
        }

        return sprintf('%s-%06d', self::CODE_PREFIX, $next);
    }

    public function down(): void
    {
        if (! Schema::hasTable('request_locations') || ! Schema::hasColumn('request_locations', 'location_id')) {
            return;
        }

        if (Schema::hasTable('data_migration_log')
            && DB::table('data_migration_log')->where('migration', self::NAME)->whereNull('rolled_back_at')->exists()) {
            throw new RuntimeException('Migration 013 down refused: data_migration_log holds live 013 rows. Run `php artisan dms:migration-013-rollback` first.');
        }
        if (DB::table('request_locations')->whereNotNull('location_id')->exists()) {
            throw new RuntimeException('Migration 013 down refused: request_locations rows still have a location_id (the link would be lost). Run `php artisan dms:migration-013-rollback` first.');
        }

        Schema::table('request_locations', function (Blueprint $table) {
            $table->dropIndex(['location_id']);
        });
        Schema::table('request_locations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('location_id');
        });
    }
};
