<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        // ci/pg.sh runs the PostgreSQL suites as dms_app (S3 security review F2): the schema, grants and the RBAC
        // reference data were created by dms_owner before PHPUnit started, and dms_app has no DDL, so
        // RefreshDatabase must not run migrate:fresh.
        if (getenv('PG_APP_SUITE') === '1') {
            RefreshDatabaseState::$migrated = true;
        }

        parent::setUp();
    }
}
