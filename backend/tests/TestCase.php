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

    /** Runs a production seeding with DMS_SUPERADMIN_PASSWORD set, as a real deployment must (APR-0018). */
    protected function withSuperAdminPassword(callable $seed): void
    {
        putenv('DMS_SUPERADMIN_PASSWORD=prod-only-long-passphrase-42');
        $_ENV['DMS_SUPERADMIN_PASSWORD'] = $_SERVER['DMS_SUPERADMIN_PASSWORD'] = 'prod-only-long-passphrase-42';
        try {
            $seed();
        } finally {
            putenv('DMS_SUPERADMIN_PASSWORD');
            unset($_ENV['DMS_SUPERADMIN_PASSWORD'], $_SERVER['DMS_SUPERADMIN_PASSWORD']);
        }
    }
}
