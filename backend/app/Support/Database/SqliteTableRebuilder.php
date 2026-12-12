<?php

namespace App\Support\Database;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * SQLite has no ALTER ... ADD CONSTRAINT. This rebuilds a table from its own stored DDL with an inline column
 * reference added (or removed when $reference is null), so CHECKs, other FKs and indexes survive (the schema builder
 * would drop the CHECKs). Laravel does not wrap SQLite migrations in a transaction, so the rebuild opens its own
 * (DDL is transactional in SQLite): a failure leaves the original table untouched. A stale `<table>__rebuild` from an
 * earlier crash is dropped first. A table with triggers is refused, because DROP TABLE would silently drop them.
 * Shared by migrations 016, 017 and (T-046) 021.
 */
final class SqliteTableRebuilder
{
    public static function setColumnReference(string $table, string $column, ?string $reference): void
    {
        DB::transaction(function () use ($table, $column, $reference) {
            $ddl = DB::selectOne("select sql from sqlite_master where type = 'table' and name = ?", [$table])->sql;
            if (DB::selectOne("select 1 x from sqlite_master where type = 'trigger' and tbl_name = ?", [$table])) {
                throw new RuntimeException("Cannot rebuild {$table}: it has triggers that the rebuild would drop.");
            }
            $indexes = array_map(
                fn ($row) => $row->sql,
                DB::select("select sql from sqlite_master where type = 'index' and tbl_name = ? and sql is not null", [$table])
            );

            $pattern = '/("'.preg_quote($column, '/').'" varchar)( references "[a-z_]+"\("id"\) on delete set null)?(,)/';
            $rebuilt = preg_replace($pattern, '${1}'.($reference === null ? '' : ' '.$reference).'${3}', $ddl, 1, $count);
            if ($count !== 1) {
                throw new RuntimeException("Cannot find column {$column} in the stored DDL of {$table}.");
            }
            $rebuilt = preg_replace('/^CREATE TABLE "'.preg_quote($table, '/').'"/', 'CREATE TABLE "'.$table.'__rebuild"', $rebuilt, 1, $named);
            if ($named !== 1) {
                throw new RuntimeException("Unexpected stored DDL of {$table}.");
            }

            DB::statement("DROP TABLE IF EXISTS \"{$table}__rebuild\"");
            DB::statement($rebuilt);
            DB::statement("INSERT INTO \"{$table}__rebuild\" SELECT * FROM \"{$table}\"");
            DB::statement("DROP TABLE \"{$table}\"");
            DB::statement("ALTER TABLE \"{$table}__rebuild\" RENAME TO \"{$table}\"");
            foreach ($indexes as $index) {
                DB::statement($index);
            }
        });
    }
}
