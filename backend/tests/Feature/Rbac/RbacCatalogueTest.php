<?php

namespace Tests\Feature\Rbac;

use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\RetiredRoles;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Rbac\PermissionCatalogue;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\RbacLists;
use Tests\TestCase;

/**
 * T-049: the seeded role and permission catalogue equals SECURITY-PLAN §5.1/§5.2/§5.2a.
 * The expected matrix is parsed from the plan itself, so the document and the seeder cannot drift apart.
 */
class RbacCatalogueTest extends TestCase
{
    use RefreshDatabase;

    private const PLAN = __DIR__.'/../../../../docs/security/SECURITY-PLAN.md';

    /** Column order of the §5.1 table after the code and meaning columns. */
    private const COLUMNS = [Role::SUPER_ADMIN, Role::MANAGER, Role::SUPERVISOR, Role::DIST_ADMIN, Role::DRIVER, Role::HELPER];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function plan(): string
    {
        $text = file_get_contents(self::PLAN);
        $this->assertNotFalse($text, 'SECURITY-PLAN.md must be readable from the backend tests');

        return str_replace("\r\n", "\n", $text);
    }

    /** @return string text between two headings of the plan */
    private function section(string $from, string $to): string
    {
        $text = $this->plan();
        $start = strpos($text, $from);
        $end = strpos($text, $to, (int) $start);
        $this->assertNotFalse($start, "heading {$from} not found");
        $this->assertNotFalse($end, "heading {$to} not found");

        return substr($text, $start, $end - $start);
    }

    /**
     * Reading of a §5.1 cell. Y, v (read only), SoD and own all grant the code (the per-record rule lives in the
     * Policy). Four readings are deliberate and recorded as T-049 deviations:
     *  - "own draft only" / "add via request form only" (DA): the permission named in the cell is `request:enter`,
     *    so the row's own code is not granted;
     *  - "template only" (DR, HP): SP §5.2 says driver and helper hold field permissions only, so `readiness:view` is not granted;
     *  - "v ‡" on `admin:users` / `admin:roles` (MG): the permission code also writes, and §5.2 says Manager lacks
     *    `admin:*` write, so it is not granted until T-053 splits read from write.
     */
    private function grants(string $code, string $role, string $cell): bool
    {
        if (str_starts_with($cell, '—')) {
            return false;
        }
        if (str_starts_with($cell, 'own draft only') || str_starts_with($cell, 'add via request form only') || str_starts_with($cell, 'template only')) {
            return false;
        }
        if (in_array($code, ['admin:users', 'admin:roles'], true) && $role === Role::MANAGER) {
            return false;
        }

        return true;
    }

    /** @return array<string, array{0: string, 1: list<string>}> code => [meaning, roles] */
    private function matrixFromPlan(): array
    {
        $rows = [];
        foreach (explode("\n", $this->section('### 5.1 Permission catalogue', '### 5.1a')) as $line) {
            if (! str_starts_with($line, '| `')) {
                continue;
            }
            $cells = array_map('trim', explode('|', trim($line, '| ')));
            $code = trim($cells[0], '`');
            $roles = [];
            foreach (self::COLUMNS as $i => $role) {
                if ($this->grants($code, $role, $cells[2 + $i])) {
                    $roles[] = $role;
                }
            }
            $rows[$code] = [$cells[1], $roles];
        }

        return $rows;
    }

    /** @return list<string> */
    private function codesInBullet(string $text, string $marker): array
    {
        foreach (explode("\n", $text) as $line) {
            if (str_starts_with($line, "- **{$marker}")) {
                preg_match_all('/`([a-z_]+:[a-z_*-]+)`/', $line, $m);

                return $m[1];
            }
        }
        $this->fail("bullet {$marker} not found");
    }

    public function test_seeder_equals_matrix(): void
    {
        $expected = $this->matrixFromPlan();
        $this->assertCount(53, $expected, 'the plan table has 53 permission rows');

        $this->assertEqualsCanonicalizing(array_keys($expected), Permission::pluck('code')->all(), 'permission codes');
        $this->assertEqualsCanonicalizing(array_keys($expected), PermissionCatalogue::codes(), 'catalogue class codes');

        foreach (self::COLUMNS as $role) {
            $want = array_keys(array_filter($expected, fn ($row) => in_array($role, $row[1], true)));
            $got = Role::where('code', $role)->firstOrFail()->permissions()->pluck('code')->all();
            $this->assertEqualsCanonicalizing($want, $got, "permissions of {$role}");
            $this->assertEqualsCanonicalizing($want, PermissionCatalogue::matrix()[$role], "catalogue class matrix of {$role}");
        }
    }

    public function test_six_active_roles_with_channels(): void
    {
        $active = Role::whereNull('retired_at')->pluck('channel', 'code')->all();
        $this->assertEquals([
            Role::SUPER_ADMIN => 'web', Role::MANAGER => 'web', Role::SUPERVISOR => 'web', Role::DIST_ADMIN => 'web',
            Role::DRIVER => 'field', Role::HELPER => 'field',
        ], $active);
    }

    public function test_seven_retired_roles_are_marked_and_admin_is_never_reused(): void
    {
        $this->assertCount(7, RetiredRoles::CODES);
        foreach (RetiredRoles::CODES as $code) {
            $role = Role::where('code', $code)->firstOrFail();
            $this->assertNotNull($role->retired_at, "{$code} retired");
            $this->assertSame('none', $role->channel, "{$code} channel");
        }
        $this->assertNotContains('admin', Role::ACTIVE, 'admin is retired and its code is never reused');
        $this->assertContains('admin', RetiredRoles::CODES);
    }

    public function test_seeder_is_idempotent_and_keeps_retired_at(): void
    {
        $retiredAt = Role::where('code', RetiredRoles::ADMIN)->value('retired_at');
        $before = [Role::count(), Permission::count(), DB::table('role_permission')->count()];

        $this->travel(2)->days();
        $this->seed(RbacSeeder::class);
        $this->seed(DmsSeeder::class);
        $this->seed(DmsSeeder::class);

        $this->assertSame($before, [Role::count(), Permission::count(), DB::table('role_permission')->count()]);
        $this->assertEquals($retiredAt, Role::where('code', RetiredRoles::ADMIN)->value('retired_at'), 'retired_at is not rewritten');
    }

    public function test_seeder_removes_sprint_2_permission_codes(): void
    {
        Permission::create(['code' => 'plan:manage', 'description' => 'old']);
        Role::where('code', Role::MANAGER)->firstOrFail()->permissions()->attach(Permission::where('code', 'plan:manage')->value('id'));

        $this->seed(RbacSeeder::class);

        $this->assertNull(Permission::where('code', 'plan:manage')->first());
        $this->assertSame(0, DB::table('role_permission')->whereNotIn('permission_id', Permission::pluck('id'))->count());
    }

    public function test_every_permission_is_classified(): void
    {
        $operational = RbacLists::OPERATIONAL_PERMISSIONS;
        $non = RbacLists::NON_OPERATIONAL_PERMISSIONS;

        $this->assertSame([], array_values(array_intersect($operational, $non)), 'a code is in exactly one list');
        $this->assertSame([], array_values(array_diff(Permission::pluck('code')->all(), $operational, $non)), 'unclassified permission codes');
        $this->assertSame([], array_values(array_diff([...$operational, ...$non], Permission::pluck('code')->all())), 'listed code that is not a permission');
        $this->assertSame(count($operational) + count($non), Permission::count());
    }

    public function test_super_admin_has_no_operational_permission(): void
    {
        $held = Role::where('code', Role::SUPER_ADMIN)->firstOrFail()->permissions()->pluck('code')->all();

        $this->assertSame([], array_values(array_intersect($held, RbacLists::OPERATIONAL_PERMISSIONS)));
        $this->assertNotEmpty($held, 'Super Admin has read and administration permissions');
        $this->assertSame([], array_values(array_filter($held, fn ($c) => str_starts_with($c, 'field:'))), 'no field:* permission');
    }

    public function test_operational_list_matches_section_5_2a(): void
    {
        $section = $this->section('### 5.2a Operational permissions', '### 5.3');
        $docOperational = $this->codesInBullet($section, 'Operational');
        $docNon = $this->codesInBullet($section, 'Non-operational');

        // "every `field:*` and `trip:field-read` permission" is expanded from the catalogue.
        $fieldCodes = array_values(array_filter(PermissionCatalogue::codes(), fn ($c) => str_starts_with($c, 'field:')));
        $docOperational = array_values(array_unique(array_merge(
            array_diff($docOperational, ['field:*']), $fieldCodes, ['trip:field-read'],
        )));
        $this->assertEqualsCanonicalizing($docOperational, RbacLists::OPERATIONAL_PERMISSIONS, 'operational list equals §5.2a');

        // The non-operational bullet names its codes; "the view permissions" are the rest of that list.
        $this->assertSame([], array_values(array_diff($docNon, RbacLists::NON_OPERATIONAL_PERMISSIONS)), 'every code named in §5.2a is in the constant');
        $views = array_diff(RbacLists::NON_OPERATIONAL_PERMISSIONS, $docNon);
        foreach ($views as $code) {
            $this->assertMatchesRegularExpression('/:view$|^request:(warnings|control-view)$/', $code, "{$code} must be a view permission");
        }
    }

    public function test_dist_admin_has_no_admin_permission(): void
    {
        $held = Role::where('code', Role::DIST_ADMIN)->firstOrFail()->permissions()->pluck('code')->all();

        $this->assertSame([], array_values(array_filter($held, fn ($c) => str_starts_with($c, 'admin:'))));
        $this->assertNotContains('integration:outbox', $held);
        $this->assertNotContains('erp:connection', $held);
    }

    public function test_retired_roles_have_no_permissions(): void
    {
        // Pre-seed grants as an old database would have them, then re-run the seeder.
        $old = Permission::create(['code' => 'warehouse:operate', 'description' => 'old']);
        foreach (RetiredRoles::CODES as $code) {
            Role::where('code', $code)->firstOrFail()->permissions()->attach($old->id);
        }
        $this->seed(RbacSeeder::class);

        foreach (RetiredRoles::CODES as $code) {
            $this->assertSame(0, Role::where('code', $code)->firstOrFail()->permissions()->count(), "{$code} holds nothing");
        }

        // No demo user holds a retired role (F7: no user_role row for a retired role after the cutover state).
        $this->seed(DmsSeeder::class);
        $this->assertSame(0, DB::table('user_role')->whereIn('role_id', Role::whereNotNull('retired_at')->select('id'))->count());
    }

    public function test_a_user_holding_a_retired_role_has_no_role_and_no_permission(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach(Role::where('code', RetiredRoles::ADMIN)->firstOrFail());
        // A retired role that still carried a grant (a stale database) must still contribute nothing.
        Role::where('code', RetiredRoles::ADMIN)->firstOrFail()->permissions()->attach(Permission::where('code', 'plan:build')->value('id'));
        $user = $user->fresh();

        $this->assertFalse($user->hasRole(RetiredRoles::ADMIN));
        $this->assertFalse($user->hasAnyRole([RetiredRoles::ADMIN]));
        $this->assertFalse($user->hasPermission('plan:build'));
    }

    public function test_no_policy_references_retired_role(): void
    {
        $retired = RetiredRoles::CODES;
        $constants = array_map(fn ($c) => 'Role::'.strtoupper($c), $retired);
        $files = array_merge(
            glob(base_path('app/Domain/*/Policies/*.php')),
            glob(base_path('app/Domain/*/Policies/**/*.php')),
            glob(base_path('database/seeders/*.php')),
            glob(base_path('app/Domain/*/Http/Requests/*.php')),
            glob(base_path('app/Domain/*/Http/Queries/*.php')),
        );
        $this->assertNotEmpty($files);

        foreach (array_unique($files) as $file) {
            $source = file_get_contents($file);
            foreach ($constants as $const) {
                $this->assertStringNotContainsString($const, $source, "{$file} references {$const}");
            }
            foreach ($retired as $code) {
                $this->assertDoesNotMatchRegularExpression('/[\'"]'.$code.'[\'"]/', $source, "{$file} names retired role '{$code}'");
            }
            $this->assertStringNotContainsString('RetiredRoles::', str_replace('RetiredRoles::CODES', '', $source), "{$file} uses a retired role constant");
        }

        // Any hasRole/hasAnyRole call anywhere in app/ names only active roles.
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(base_path('app')));
        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }
            $source = file_get_contents($file->getPathname());
            if (preg_match_all('/hasA?n?y?Role\(([^)]*)\)/', $source, $calls)) {
                foreach ($calls[1] as $args) {
                    foreach ($retired as $code) {
                        $this->assertStringNotContainsString("'{$code}'", $args, "{$file->getPathname()} role check names '{$code}'");
                    }
                    $this->assertStringNotContainsString('RetiredRoles', $args);
                }
            }
        }
    }
}
