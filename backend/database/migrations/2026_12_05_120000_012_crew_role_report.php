<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Migration 012 (T-040, DATABASE-SCHEMA sections 5.4 and 13): crew role report. REPORT ONLY, no data change.
 *
 * `crew_members.role = 'crew'` stays valid in the database, but new rows must be `driver` or `helper`
 * (CR-08). The migration does not guess: it writes the legacy rows to the deployment log for a Supervisor
 * to reclassify. The log carries ids only (name and phone are PII; the Supervisor looks the rows up in the
 * app). One summary line, then one line per chunk of ids. Re-running only repeats the report.
 *
 * ROLLBACK: nothing to undo.
 */
return new class extends Migration
{
    private const CHUNK = 100;

    public function up(): void
    {
        $this->report();
    }

    /** Logs the ids of `role='crew'` rows and returns them. Reads only. */
    public function report(): array
    {
        $ids = DB::table('crew_members')->where('role', 'crew')->orderBy('id')->pluck('id')->all();

        if ($ids === []) {
            Log::info('migration 012 crew_role_report: no crew_members with role=crew, nothing to reclassify');

            return [];
        }

        Log::warning('migration 012 crew_role_report: crew_members with legacy role=crew need reclassification to driver or helper by a Supervisor', [
            'count' => count($ids),
        ]);
        foreach (array_chunk($ids, self::CHUNK) as $chunk) {
            Log::warning('migration 012 crew_role_report: ids', ['ids' => $chunk]);
        }

        return $ids;
    }

    public function down(): void
    {
        // Report only: no schema or data to restore.
    }
};
