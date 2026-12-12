<?php

namespace App\Support\Database;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * SQLite has no ALTER ... ADD CONSTRAINT. This rebuilds a table from its own stored DDL with a foreign key added,
 * changed or removed, so CHECKs, other FKs and indexes survive (the schema builder would drop the CHECKs). Laravel does
 * not wrap SQLite migrations in a transaction, so the rebuild opens its own (DDL is transactional in SQLite): a failure
 * leaves the original table untouched. A stale `<table>__rebuild` from an earlier crash is dropped first. A table with
 * triggers is refused, because DROP TABLE would silently drop them: rebuild first, create triggers afterwards, and drop
 * them again before a later rebuild (migration 021 does exactly that in both directions).
 * Foreign key enforcement is switched off for the copy when no outer transaction is open (PRAGMA foreign_keys is a
 * no-op inside one), so dropping the old table cannot cascade into child rows; `foreign_key_check` then proves the
 * result. Shared by migrations 016, 017 and (T-046) 021.
 */
final class SqliteTableRebuilder
{
    private const ACTIONS = 'set null|cascade|restrict|no action';

    /** Inline `"column" varchar` column of raw DDL: add (or with null remove) its reference clause. */
    public static function setColumnReference(string $table, string $column, ?string $reference): void
    {
        self::rebuild($table, function (string $ddl) use ($table, $column, $reference) {
            $pattern = '/("'.preg_quote($column, '/').'" varchar)( references "[a-z_]+"\("id"\) on delete set null)?(,)/';
            $rebuilt = preg_replace($pattern, '${1}'.($reference === null ? '' : ' '.$reference).'${3}', $ddl, 1, $count);
            if ($count !== 1) {
                throw new RuntimeException("Cannot find column {$column} in the stored DDL of {$table}.");
            }

            return $rebuilt;
        });
    }

    /**
     * Change the ON DELETE action of existing foreign keys (table-level `foreign key(..) references ..` from the schema
     * builder, or an inline `REFERENCES` of raw DDL).
     *
     * @param  array<string, string>  $actions  column => 'restrict' | 'cascade' | 'set null' | 'no action'
     */
    public static function setForeignKeyActions(string $table, array $actions): void
    {
        self::rebuild($table, function (string $ddl) use ($table, $actions) {
            foreach ($actions as $column => $action) {
                $q = preg_quote($column, '/');
                $tableLevel = '/(foreign key\s*\(\s*"?'.$q.'"?\s*\)\s*references\s+"?\w+"?\s*\(\s*"?\w+"?\s*\)\s*)on delete\s+(?:'.self::ACTIONS.')/i';
                $ddl = preg_replace($tableLevel, '${1}on delete '.$action, $ddl, 1, $count);
                if ($count === 0) {
                    $inline = '/(\b"?'.$q.'"?\s+[^,]*?\breferences\s+"?\w+"?\s*\(\s*"?\w+"?\s*\)\s*on delete\s+)(?:'.self::ACTIONS.')/i';
                    $ddl = preg_replace($inline, '${1}'.$action, $ddl, 1, $count);
                }
                if ($count !== 1) {
                    throw new RuntimeException("Cannot find the foreign key on {$table}.{$column} in the stored DDL.");
                }
            }

            return $ddl;
        });
    }

    /** Add a foreign key to a plain nullable/NOT NULL inline column of raw DDL (`field_event_id varchar NULL,`). */
    public static function addForeignKey(string $table, string $column, string $refTable, string $refColumn, string $action): void
    {
        self::rebuild($table, function (string $ddl) use ($table, $column, $refTable, $refColumn, $action) {
            $q = preg_quote($column, '/');
            $pattern = '/(\b"?'.$q.'"?\s+\w+(?:\(\d+\))?(?:\s+(?:NOT\s+)?NULL)?)(\s*,)/i';
            $rebuilt = preg_replace($pattern, '${1} REFERENCES "'.$refTable.'" ("'.$refColumn.'") ON DELETE '.strtoupper($action).'${2}', $ddl, 1, $count);
            if ($count !== 1) {
                throw new RuntimeException("Cannot find column {$column} in the stored DDL of {$table}.");
            }

            return $rebuilt;
        });
    }

    /** Remove the foreign key of a column (inline or table-level), keeping the column. */
    public static function dropForeignKey(string $table, string $column): void
    {
        self::rebuild($table, function (string $ddl) use ($table, $column) {
            $q = preg_quote($column, '/');
            $tableLevel = '/,\s*foreign key\s*\(\s*"?'.$q.'"?\s*\)\s*references\s+"?\w+"?\s*\(\s*"?\w+"?\s*\)(?:\s*on delete\s+(?:'.self::ACTIONS.'))?(?:\s*on update\s+(?:'.self::ACTIONS.'))?/i';
            $ddl = preg_replace($tableLevel, '', $ddl, 1, $count);
            if ($count === 0) {
                $inline = '/(\b"?'.$q.'"?\s+[^,]*?)\s+references\s+"?\w+"?\s*\(\s*"?\w+"?\s*\)(?:\s*on delete\s+(?:'.self::ACTIONS.'))?(?:\s*on update\s+(?:'.self::ACTIONS.'))?/i';
                $ddl = preg_replace($inline, '${1}', $ddl, 1, $count);
            }
            if ($count !== 1) {
                throw new RuntimeException("Cannot find the foreign key on {$table}.{$column} in the stored DDL.");
            }

            return $ddl;
        });
    }

    /** @param callable(string):string $transform stored DDL in, new DDL (still named after the old table) out */
    private static function rebuild(string $table, callable $transform): void
    {
        $restoreForeignKeys = false;
        if (DB::transactionLevel() === 0 && (int) DB::selectOne('PRAGMA foreign_keys')->foreign_keys === 1) {
            DB::statement('PRAGMA foreign_keys = OFF');
            $restoreForeignKeys = true;
        }

        try {
            DB::transaction(function () use ($table, $transform) {
                $ddl = DB::selectOne("select sql from sqlite_master where type = 'table' and name = ?", [$table])->sql;
                if (DB::selectOne("select 1 x from sqlite_master where type = 'trigger' and tbl_name = ?", [$table])) {
                    throw new RuntimeException("Cannot rebuild {$table}: it has triggers that the rebuild would drop.");
                }
                $indexes = array_map(
                    fn ($row) => $row->sql,
                    DB::select("select sql from sqlite_master where type = 'index' and tbl_name = ? and sql is not null", [$table])
                );

                $rebuilt = $transform($ddl);
                $rebuilt = preg_replace('/^CREATE TABLE "?'.preg_quote($table, '/').'"?/i', 'CREATE TABLE "'.$table.'__rebuild"', $rebuilt, 1, $named);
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
                if (DB::select("PRAGMA foreign_key_check(\"{$table}\")") !== []) {
                    throw new RuntimeException("Rebuild of {$table} refused: rows would violate a foreign key.");
                }
            });
        } finally {
            if ($restoreForeignKeys) {
                DB::statement('PRAGMA foreign_keys = ON');
            }
        }
    }
}
