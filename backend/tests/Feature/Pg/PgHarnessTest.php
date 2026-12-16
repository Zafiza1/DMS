<?php

namespace Tests\Feature\Pg;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\SkippedWithMessageException;
use Tests\Support\PgRequirement;
use Tests\Support\PgTestCase;

class PgHarnessTest extends PgTestCase
{
    protected function enforcePostgresInSetUp(): bool
    {
        return false;
    }

    /** Runs on every engine: proves the guard fails (not skips) when CI requires PostgreSQL. */
    #[Group('pgharness')]
    public function test_fails_on_wrong_driver(): void
    {
        $failed = null;
        try {
            PgRequirement::enforce('sqlite', null, true);
        } catch (AssertionFailedError $e) {
            $failed = $e;
        }
        $this->assertNotNull($failed, 'CI_REQUIRE_PG=1 on SQLite must fail, not skip');
        $this->assertStringContainsString('CI_REQUIRE_PG=1', $failed->getMessage());

        $failed = null;
        try {
            PgRequirement::enforce('pgsql', 160011, true);
        } catch (AssertionFailedError $e) {
            $failed = $e;
        }
        $this->assertNotNull($failed, 'PostgreSQL 16 must fail when 17 is required');

        PgRequirement::enforce('pgsql', 170004, true);

        $this->expectException(SkippedWithMessageException::class);
        $this->expectExceptionMessage(PgRequirement::SKIP_MARKER);
        PgRequirement::enforce('sqlite', null, false);
    }

    #[Group('pgsql')]
    public function test_two_roles_available(): void
    {
        $this->requirePostgres();

        $owner = DB::connection('pgsql_owner')->selectOne('select current_user as u')->u;
        $app = DB::connection('pgsql_app')->selectOne('select current_user as u')->u;

        $this->assertSame(config('database.connections.pgsql_owner.username'), $owner);
        $this->assertSame(config('database.connections.pgsql_app.username'), $app);
        $this->assertNotSame($owner, $app);
    }

    #[Group('pgsql')]
    public function test_app_role_cannot_create_tables(): void
    {
        $this->requirePostgres();

        $app = DB::connection('pgsql_app');
        $app->beginTransaction();
        try {
            $app->statement('create table pg_harness_should_fail (id int)');
            $this->fail('dms_app must not be able to run DDL');
        } catch (QueryException $e) {
            $this->assertSame('42501', $e->getCode());
        } finally {
            $app->rollBack();
        }
    }

    /** Group attributes are not inherited: every PgTestCase subclass must declare group `pgsql` itself. */
    #[Group('pgharness')]
    public function test_every_pg_test_class_is_in_group_pgsql(): void
    {
        $root = base_path('tests');
        $found = 0;
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root)) as $file) {
            // Only class files: `class_exists()` autoloads, which would run scripts such as tests/Support/confirm_child.php.
            if ($file->getExtension() !== 'php' || ! preg_match('/^[A-Z][A-Za-z0-9]*$/', $file->getBasename('.php'))) {
                continue;
            }
            $relative = substr($file->getPathname(), strlen($root) + 1, -4);
            $class = 'Tests\\'.str_replace(DIRECTORY_SEPARATOR, '\\', $relative);
            if (! class_exists($class) || ! is_subclass_of($class, PgTestCase::class)) {
                continue;
            }
            $found++;
            $groups = array_map(
                fn ($a) => $a->getArguments()[0] ?? null,
                (new \ReflectionClass($class))->getAttributes(Group::class),
            );
            // PgHarnessTest sets groups per method (it also holds a non-PG test).
            if ($class === self::class) {
                continue;
            }
            $this->assertContains('pgsql', $groups, "{$class} extends PgTestCase but lacks #[Group('pgsql')]");
        }
        $this->assertGreaterThan(0, $found);
    }
}
