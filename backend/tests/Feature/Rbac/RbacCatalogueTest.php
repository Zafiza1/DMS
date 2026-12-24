<?php

namespace Tests\Feature\Rbac;

use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\RetiredRoles;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Rbac\PermissionCatalogue;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DmsSeeder;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\LegacyGrants;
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

    /** @var array<string, array<string, string>> raw cell text by permission code and role, filled by matrixFromPlan() */
    private array $cells = [];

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
     */
    private function grants(string $code, string $role, string $cell): bool
    {
        if (str_starts_with($cell, '—')) {
            return false;
        }
        if (str_starts_with($cell, 'own draft only') || str_starts_with($cell, 'add via request form only') || str_starts_with($cell, 'template only')) {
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
            $this->cells[$code] = array_combine(self::COLUMNS, array_slice($cells, 2, 6));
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
        $this->assertCount(62, $expected, 'the plan table has 62 permission rows');

        // The deviation cells: if the plan text changes, this fails and someone must decide again (T-049 deviations).
        $this->assertSame('own draft only (`request:enter`)', $this->cells['request:cancel'][Role::DIST_ADMIN]);
        $this->assertSame('add via request form only (`request:enter`)', $this->cells['location:manage'][Role::DIST_ADMIN]);
        $this->assertSame('template only', $this->cells['readiness:view'][Role::DRIVER]);
        $this->assertSame('template only', $this->cells['readiness:view'][Role::HELPER]);
        $this->assertSame('Y (other than requester and target)', $this->cells['admin:role-confirm'][Role::MANAGER]); // APR-0011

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

    // Owner-only on PostgreSQL (S3 security review F2): ci/pg.sh runs it as dms_owner, the rest of the suite as dms_app.
    #[Group('pg-owner')]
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

    // Owner-only on PostgreSQL (S3 security review F2): ci/pg.sh runs it as dms_owner, the rest of the suite as dms_app.
    #[Group('pg-owner')]
    public function test_retired_roles_have_no_permissions(): void
    {
        // Pre-seed grants as an old database would have them, then re-run the seeder.
        $grant = Permission::where('code', 'plan:build')->firstOrFail();
        foreach (RetiredRoles::CODES as $code) {
            Role::where('code', $code)->firstOrFail()->permissions()->attach($grant->id);
        }
        $this->seed(RbacSeeder::class);

        foreach (RetiredRoles::CODES as $code) {
            $this->assertSame(0, Role::where('code', $code)->firstOrFail()->permissions()->count(), "{$code} holds nothing");
        }

        // No demo user holds a retired role (F7: no user_role row for a retired role after the cutover state).
        $this->seed(DmsSeeder::class);
        $this->assertSame(0, DB::table('user_role')->whereIn('role_id', Role::whereNotNull('retired_at')->select('id'))->count());
    }

    // Owner-only on PostgreSQL (S3 security review F2): ci/pg.sh runs it as dms_owner, the rest of the suite as dms_app.
    #[Group('pg-owner')]
    public function test_a_user_holding_a_retired_role_has_no_role_and_no_permission(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        LegacyGrants::attach($user, Role::where('code', RetiredRoles::ADMIN)->firstOrFail());
        // A retired role that still carried a grant (a stale database) must still contribute nothing.
        Role::where('code', RetiredRoles::ADMIN)->firstOrFail()->permissions()->attach(Permission::where('code', 'plan:build')->value('id'));
        $user = $user->fresh();

        $this->assertFalse($user->hasRole(RetiredRoles::ADMIN));
        $this->assertFalse($user->hasAnyRole([RetiredRoles::ADMIN]));
        $this->assertFalse($user->hasPermission('plan:build'));
    }

    // Owner-only on PostgreSQL (S3 security review F2): ci/pg.sh runs it as dms_owner, the rest of the suite as dms_app.
    #[Group('pg-owner')]
    public function test_retired_code_without_retired_at_and_unknown_code_hold_nothing(): void
    {
        // An unseeded old database: retired codes exist with retired_at NULL and still carry grants.
        $grant = Permission::where('code', 'plan:build')->firstOrFail();
        $old = Role::create(['code' => 'planner_copy_check', 'name' => 'x']); // unknown code with a catalogue permission
        $old->permissions()->attach($grant->id);
        LegacyGrants::unretire(RetiredRoles::PLANNER);
        Role::where('code', RetiredRoles::PLANNER)->firstOrFail()->permissions()->attach($grant->id);

        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach(Role::whereIn('code', [RetiredRoles::PLANNER, 'planner_copy_check'])->pluck('id'));
        $user = $user->fresh();

        $this->assertFalse($user->hasRole(RetiredRoles::PLANNER), 'retired code with retired_at NULL');
        $this->assertFalse($user->hasRole('planner_copy_check'), 'unknown code');
        $this->assertFalse($user->hasAnyRole([RetiredRoles::PLANNER, 'planner_copy_check']));
        $this->assertFalse($user->hasPermission('plan:build'));

        // The seeder empties the grants of every role outside the six, unknown codes included, and re-retires the old code.
        $this->seed(RbacSeeder::class);
        $this->assertSame(0, Role::where('code', 'planner_copy_check')->firstOrFail()->permissions()->count());
        $this->assertSame(0, Role::where('code', RetiredRoles::PLANNER)->firstOrFail()->permissions()->count());
        $this->assertNotNull(Role::where('code', RetiredRoles::PLANNER)->value('retired_at'));
    }

    public function test_a_user_without_request_view_cannot_read_a_request_they_entered(): void
    {
        $this->seed(DmsSeeder::class);
        $driver = User::where('email', 'driver@dms.local')->firstOrFail();
        $request = DistributionRequest::factory()->create(['requester_user_id' => $driver->id, 'status' => 'in_review']);

        $this->assertFalse($driver->can('view', $request));
        $this->actingAs($driver)->getJson("/api/v1/requests/{$request->id}")->assertForbidden();
        $this->actingAs($driver)->getJson('/api/v1/requests')->assertForbidden();
    }

    public function test_production_seeding_creates_the_catalogue_and_only_the_primary_super_admin(): void
    {
        $this->app['env'] = 'production';
        $this->withSuperAdminPassword(fn () => $this->app->make(DatabaseSeeder::class)->run()); // direct call: db:seed would prompt in production

        // APR-0018: the primary Super Admin only, no demo account, forced password change, no e-mail.
        $only = User::sole();
        $this->assertTrue($only->is_primary_super_admin);
        $this->assertTrue($only->must_change_password);
        $this->assertNull($only->email);
        $this->assertSame('superadmin', $only->username);
        $this->assertSame(13, Role::count());
        $this->assertSame(62, Permission::count());
        $this->assertNotEmpty(Role::where('code', Role::SUPER_ADMIN)->firstOrFail()->permissions()->pluck('code')->all());
    }

    /** Every deploy runs the seeder (deploy/gcp/migrate.sh): without the secret it seeds no user and does not fail. */
    public function test_production_seeding_without_a_super_admin_password_seeds_no_user(): void
    {
        $this->app['env'] = 'production';

        $this->app->make(DatabaseSeeder::class)->run();

        $this->assertSame(0, User::count());
        $this->assertSame(13, Role::count());
    }

    public function test_no_policy_references_retired_role(): void
    {
        $retired = RetiredRoles::CODES;
        $constants = array_map(fn ($c) => 'Role::'.strtoupper($c), $retired);
        // The only places allowed to name retired roles: their own constant holder, the seeder that retires them and the 020 cutover (T-054).
        $allowed = [
            'app/Domain/Identity/Models/RetiredRoles.php', 'database/seeders/RbacSeeder.php',
            'app/Domain/Identity/Cutover/RoleCutover.php', 'app/Domain/Identity/Cutover/RoleCutoverRollback.php', 'app/Domain/Identity/Cutover/RoleMapping.php', 'app/Domain/Identity/Cutover/RoleCutoverSignoff.php',
        ];

        $files = [];
        foreach ([base_path('app'), base_path('database/seeders')] as $dir) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)) as $file) {
                if ($file->isFile() && $file->getExtension() === 'php') {
                    $files[] = str_replace('\\', '/', substr($file->getPathname(), strlen(base_path()) + 1));
                }
            }
        }
        $this->assertNotEmpty($files);
        $this->assertContains('app/Domain/Fleet/Policies/FleetPolicy.php', $files, 'the scan reaches the policies');

        foreach ($files as $relative) {
            if (in_array($relative, $allowed, true)) {
                continue;
            }
            $source = file_get_contents(base_path($relative));
            foreach ($constants as $const) {
                $this->assertStringNotContainsString($const, $source, "{$relative} references {$const}");
            }
            $this->assertStringNotContainsString('RetiredRoles', $source, "{$relative} uses RetiredRoles");
            $strict = str_contains($relative, '/Policies/') || str_starts_with($relative, 'database/seeders');
            foreach ($retired as $code) {
                // Policies and seeders name no retired code at all; elsewhere the enum value 'planner'
                // (plan change source) is legitimate, so only role checks are inspected.
                $pattern = $strict
                    ? '/[\x27\x22]'.$code.'[\x27\x22]/'
                    : '/hasA?n?y?Role\([^)]*[\x27\x22]'.$code.'[\x27\x22]/';
                $this->assertDoesNotMatchRegularExpression($pattern, $source, "{$relative} names retired role '{$code}'");
            }
        }
    }
}
