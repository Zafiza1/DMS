<?php

namespace Tests\Feature\Pg;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\PgTestCase;

/**
 * T-060 (independent QA): migrate up / down / up on PostgreSQL 17. PostgreSQL DDL is transactional, so the whole
 * round trip runs inside the test transaction (the migrator nests in it with savepoints) and leaves the shared test
 * database, its triggers and its grants untouched. The fingerprint is read from the catalog: columns with types,
 * indexes, constraints, triggers, functions. ACLs are excluded on purpose (grants.sql is applied after migrate).
 */
#[Group('pgsql')]
#[Group('pg-owner')]
class T060MigrationRoundTripPgTest extends PgTestCase
{
    use DatabaseTransactions;

    /** @return array<string, list<string>> */
    private function fingerprint(): array
    {
        $list = fn (string $sql) => array_map(fn ($r) => implode('|', array_map('strval', (array) $r)), DB::select($sql));

        return [
            'columns' => $list("select table_name, column_name, data_type, is_nullable, coalesce(column_default, '') from information_schema.columns where table_schema = 'public' order by 1, 2"),
            'indexes' => $list("select tablename, indexname, indexdef from pg_indexes where schemaname = 'public' order by 1, 2"),
            'constraints' => $list("select conrelid::regclass::text, conname, pg_get_constraintdef(oid) from pg_constraint where connamespace = 'public'::regnamespace order by 1, 2"),
            'triggers' => $list('select tgrelid::regclass::text, tgname, tgenabled, pg_get_triggerdef(oid) from pg_trigger where not tgisinternal order by 1, 2'),
            'functions' => $list("select proname, md5(prosrc) from pg_proc where pronamespace = 'public'::regnamespace order by 1"),
            'tables' => $list("select tablename from pg_tables where schemaname = 'public' order by 1"),
        ];
    }

    private function migrate(string $command, array $options = []): void
    {
        $exit = Artisan::call($command, $options + ['--force' => true]);
        $this->assertSame(0, $exit, $command.': '.Artisan::output());
    }

    public function test_migrate_down_to_zero_and_up_again_gives_the_same_schema_including_triggers(): void
    {
        $first = $this->fingerprint();
        $this->assertContains('audit_logs', $first['tables']);
        $this->assertNotSame([], $first['triggers']);

        $this->migrate('migrate:reset');
        $afterDown = $this->fingerprint();
        $this->assertSame(['migrations'], $afterDown['tables'], 'down() of every migration drops every table it created');
        $this->assertSame([], $afterDown['triggers'], 'and every trigger');
        $this->assertSame([], $afterDown['functions'], 'and every trigger function');

        $this->migrate('migrate');
        $second = $this->fingerprint();
        foreach ($first as $kind => $rows) {
            $this->assertSame($rows, $second[$kind], "{$kind} after up/down/up equals {$kind} after the first up");
        }
        $this->assertSame(1, (int) DB::selectOne("select count(*) c from pg_trigger where tgrelid = 'audit_logs'::regclass and tgfoid = 'public.dms_deny_truncate'::regproc")->c);
    }

    public function test_a_step_rollback_of_the_latest_migrations_and_up_again_is_idempotent(): void
    {
        $first = $this->fingerprint();
        $applied = (int) DB::selectOne('select count(*) c from migrations')->c;

        $this->migrate('migrate:rollback', ['--step' => 5]);
        $this->assertSame($applied - 5, (int) DB::selectOne('select count(*) c from migrations')->c, 'five migrations were really rolled back');
        $this->migrate('migrate');

        $this->assertSame($first, $this->fingerprint());
    }
}
