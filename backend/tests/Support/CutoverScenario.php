<?php

namespace Tests\Support;

use App\Domain\Identity\Cutover\SignedList;
use App\Domain\Identity\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Foundation\MaintenanceMode as MaintenanceModeContract;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * T-054: a pre-cutover database (old roles, old permissions, tokens, sessions, a signed-off batch) shared by the
 * SQLite and the PostgreSQL cutover tests, and a fake maintenance driver (the real one writes storage/framework/down).
 */
trait CutoverScenario
{
    /** @var array<string, string> role code => id */
    protected array $roleIds = [];

    /** @var array<string, User> */
    protected array $u = [];

    protected string $batchId;

    protected const LABEL = 'cr-0001-cutover';

    protected function setMaintenance(bool $down): void
    {
        $this->app->instance(MaintenanceModeContract::class, new class($down) implements MaintenanceModeContract
        {
            public function __construct(private bool $down) {}

            public function activate(array $payload): void
            {
                $this->down = true;
            }

            public function deactivate(): void
            {
                $this->down = false;
            }

            public function active(): bool
            {
                return $this->down;
            }

            public function data(): array
            {
                return [];
            }
        });
    }

    /** Old model: roles without retired_at, the old codes holding permissions, old users. */
    protected function buildScenario(bool $signedOff = true, string $managerSignoff = 'mgr1'): void
    {
        foreach (['admin', 'manager', 'driver', 'planner', 'fleet_coordinator', 'requester', 'approver', 'warehouse', 'auditor'] as $code) {
            $this->roleIds[$code] = Role::firstOrCreate(['code' => $code], ['name' => $code])->id;
        }
        $perm = fn (string $code) => DB::table('permissions')->where('code', $code)->value('id') ?? tap((string) Str::uuid(), fn ($id) => DB::table('permissions')->insert(['id' => $id, 'code' => $code, 'created_at' => now(), 'updated_at' => now()]));
        foreach ([['admin', 'old.everything'], ['admin', 'old.users'], ['manager', 'old.approve'], ['planner', 'old.plan'], ['requester', 'old.request']] as [$role, $code]) {
            DB::table('role_permission')->insertOrIgnore(['role_id' => $this->roleIds[$role], 'permission_id' => $perm($code)]);
        }

        $make = function (string $key, array $roles, bool $active = true) {
            $user = User::factory()->create(['email' => "{$key}@dms.test", 'is_active' => $active]);
            foreach ($roles as $role) {
                DB::table('user_role')->insert(['user_id' => $user->id, 'role_id' => $this->roleIds[$role]]);
            }

            return $this->u[$key] = $user;
        };
        $make('adminA', ['admin']);                    // signed, signs off as Super Admin
        $make('adminB', ['admin']);                    // signed
        $make('adminC', ['admin']);                    // not on the signed list
        $make('mgr1', ['manager']);                    // signs off as Manager
        $make('mgr2', ['manager']);
        $make('multi', ['planner', 'fleet_coordinator']);
        $make('driver1', ['driver']);
        $make('requester1', ['requester', 'approver']);
        $make('none', []);
        $make('dormant', [], false);

        $this->u['mgr1']->createToken('web', ['web']);
        $this->u['driver1']->createToken('field', ['field']);
        DB::table('sessions')->insert(['id' => Str::random(40), 'user_id' => $this->u['mgr1']->id, 'payload' => 'x', 'last_activity' => time()]);

        DB::table('password_reset_tokens')->insert(['email' => 'mgr1@dms.test', 'token' => 'x', 'created_at' => now()]);

        $this->batchId = (string) Str::uuid();
        DB::table('role_migration_batches')->insert([
            'id' => $this->batchId, 'label' => self::LABEL, 'taken_at' => now(), 'status' => 'taken',
            'signed_off_by_manager' => $signedOff ? $this->u[$managerSignoff]->id : null,
            'signed_off_by_super_admin' => $signedOff ? $this->u['adminA']->id : null,
            'signed_off_at' => $signedOff ? now() : null,
            'notes' => $signedOff ? json_encode(['signed_list_sha256' => SignedList::hash($this->signedList())]) : null,
        ]);
        if ($signedOff) {
            DB::table('audit_logs')->insert([
                'id' => (string) Str::uuid(), 'action' => 'migration.role_signoff', 'entity_type' => 'role_migration_batch', 'entity_id' => $this->batchId,
                'after' => json_encode(['signed_list_sha256' => SignedList::hash($this->signedList())]), 'created_at' => now(),
            ]);
        }
        $this->setMaintenance(true);
    }

    /** @return list<string> */
    protected function signedList(): array
    {
        return ['adminA@dms.test', 'adminB@dms.test'];
    }

    /** @return list<string> codes the user holds now, sorted */
    protected function codes(string $key): array
    {
        return DB::table('user_role')->join('roles', 'roles.id', '=', 'user_role.role_id')
            ->where('user_role.user_id', $this->u[$key]->id)->orderBy('roles.code')->pluck('roles.code')->all();
    }

    /** Everything a failed run must leave untouched, comparable with assertSame. */
    protected function state(): array
    {
        $rows = fn (string $table, array $cols, string $order) => DB::table($table)->orderBy($order)->get($cols)->map(fn ($r) => (array) $r)->all();

        return [
            'user_role' => DB::table('user_role')->get(['user_id', 'role_id', 'granted_at', 'granted_by'])->map(fn ($r) => implode('|', (array) $r))->sort()->values()->all(),
            'users' => DB::table('users')->orderBy('id')->get(['id', 'is_active'])->map(fn ($r) => $r->id.'|'.(int) $r->is_active)->all(),
            'role_permission' => DB::table('role_permission')->get(['role_id', 'permission_id'])->map(fn ($r) => $r->role_id.'|'.$r->permission_id)->sort()->values()->all(),
            'roles' => DB::table('roles')->orderBy('code')->get(['code', 'retired_at', 'channel'])->map(fn ($r) => implode('|', (array) $r))->all(),
            'permissions' => DB::table('permissions')->count(),
            'tokens' => DB::table('personal_access_tokens')->count(),
            'sessions' => DB::table('sessions')->count(),
            'batch' => (array) DB::table('role_migration_batches')->where('id', $this->batchId)->first(),
            'snapshots' => [DB::table('user_role_snapshots')->count(), DB::table('user_status_snapshots')->count(), DB::table('role_permission_snapshots')->count()],
            'audit' => DB::table('audit_logs')->count(),
            'rcr' => $rows('role_change_requests', ['id', 'status'], 'id'),
        ];
    }
}
