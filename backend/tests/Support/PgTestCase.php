<?php

namespace Tests\Support;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Base class for PostgreSQL-only tests. Every subclass MUST carry #[Group('pgsql')] on the class
 * (PHPUnit does not inherit group attributes from a parent). See ci/pg.sh and PgRequirement.
 *
 * Connections: default (DB_*), `pgsql_owner` (dms_owner, DDL/migrations) and `pgsql_app`
 * (dms_app, DML only) - DATABASE-SCHEMA section 18.1. Savepoints: after an expected SQL error on
 * PostgreSQL the transaction is aborted, so wrap expected failures in a savepoint (or own transaction).
 */
abstract class PgTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if ($this->enforcePostgresInSetUp()) {
            $this->requirePostgres();
        }
    }

    protected function enforcePostgresInSetUp(): bool
    {
        return true;
    }

    protected function requirePostgres(): void
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $version = $driver === 'pgsql'
            ? (int) $connection->selectOne("select current_setting('server_version_num') as v")->v
            : null;
        PgRequirement::enforce($driver, $version, PgRequirement::required());
    }
}
