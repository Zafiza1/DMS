<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Migration 024 (T-053, SEC-T053-07): e-mail is unique case-insensitively. `users.email` already has a case-sensitive
 * unique index; this adds `UNIQUE (lower(email))` (an expression index, valid on PostgreSQL and SQLite) so
 * `MixedCase@x.test` and `mixedcase@x.test` cannot both exist. Refuses to run when case-variant duplicates already
 * exist (resolve them by hand first: merging accounts is a data decision). Reversible: down() drops the index.
 */
return new class extends Migration
{
    public function up(): void
    {
        $dupes = DB::table('users')->selectRaw('lower(email) as e, count(*) as n')->groupByRaw('lower(email)')->havingRaw('count(*) > 1')->pluck('n', 'e');
        if ($dupes->isNotEmpty()) {
            throw new RuntimeException('Migration 024 refused: case-variant duplicate e-mails exist ('.$dupes->keys()->implode(', ').'). Resolve them first.');
        }

        DB::statement('CREATE UNIQUE INDEX users_email_lower_unique ON users (lower(email))');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS users_email_lower_unique');
    }
};
