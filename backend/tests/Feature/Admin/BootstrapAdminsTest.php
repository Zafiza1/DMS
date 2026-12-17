<?php

namespace Tests\Feature\Admin;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Identity\Admin\Console\BootstrapAdmins;
use App\Domain\Identity\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

/** APR-0017: first Super Admin and Manager of an empty database. */
class BootstrapAdminsTest extends AdminTestCase
{
    private const SA_PASSWORD = 'Rangka-Baja-Kuat-71';

    private const MG_PASSWORD = 'Jembatan-Merah-Tua-38';

    protected function tearDown(): void
    {
        foreach ([BootstrapAdmins::SUPER_ADMIN_PASSWORD_ENV, BootstrapAdmins::MANAGER_PASSWORD_ENV] as $env) {
            putenv($env);
            unset($_SERVER[$env]);
        }
        parent::tearDown();
    }

    private function bootstrap(array $options = [], ?string $sa = self::SA_PASSWORD, ?string $mg = self::MG_PASSWORD): int
    {
        foreach ([BootstrapAdmins::SUPER_ADMIN_PASSWORD_ENV => $sa, BootstrapAdmins::MANAGER_PASSWORD_ENV => $mg] as $env => $value) {
            $value === null ? putenv($env) : putenv("{$env}={$value}");
        }

        return Artisan::call('dms:bootstrap-admins', $options + [
            '--super-admin-email' => 'Admin.Satu@Example.test', '--super-admin-name' => 'Admin Satu',
            '--manager-email' => 'manajer.satu@example.test', '--manager-name' => 'Manajer Satu',
        ]);
    }

    private function holder(string $role): ?User
    {
        return User::query()->whereHas('roles', fn ($q) => $q->where('roles.code', $role))->first();
    }

    public function test_creates_one_super_admin_and_one_manager_who_must_change_password(): void
    {
        $this->assertSame(0, $this->bootstrap());

        $sa = $this->holder(Role::SUPER_ADMIN);
        $mg = $this->holder(Role::MANAGER);
        $this->assertSame('admin.satu@example.test', $sa->email);
        $this->assertSame('manajer.satu@example.test', $mg->email);
        foreach ([[$sa, self::SA_PASSWORD], [$mg, self::MG_PASSWORD]] as [$user, $password]) {
            $this->assertTrue($user->is_active);
            $this->assertTrue($user->must_change_password);
            $this->assertTrue(Hash::check($password, $user->password));
            $this->assertCount(1, $user->roles);
        }
        $this->assertSame(2, User::count());
        // APR-0018: the bootstrapped Super Admin is the primary one and signs in with the e-mail local part.
        $this->assertTrue($sa->is_primary_super_admin);
        $this->assertFalse($mg->is_primary_super_admin);
        $this->assertSame(['admin.satu', 'manajer.satu'], [$sa->username, $mg->username]);

        $audit = AuditLog::query()->where('action', BootstrapAdmins::AUDIT_ACTION)->sole();
        $this->assertNull($audit->actor_user_id);
        $this->assertSame(['superAdmin' => $sa->id, 'manager' => $mg->id, 'mustChangePassword' => true], $audit->after);
        $this->assertStringNotContainsString(self::SA_PASSWORD, Artisan::output());
    }

    public function test_refused_once_a_super_admin_or_manager_exists(): void
    {
        foreach ([Role::SUPER_ADMIN, Role::MANAGER] as $role) {
            $existing = $this->userWith($role);
            $this->assertSame(1, $this->bootstrap());
            $this->assertStringContainsString('already exists', Artisan::output());
            $this->assertSame(0, User::query()->whereIn('email', ['admin.satu@example.test', 'manajer.satu@example.test'])->count());
            // dms_app may not DELETE users (PostgreSQL grants): deactivate instead, which no longer blocks.
            $existing->forceFill(['is_active' => false])->save();
        }
        $this->assertSame(0, AuditLog::query()->where('action', BootstrapAdmins::AUDIT_ACTION)->count());
    }

    public function test_an_inactive_holder_does_not_block(): void
    {
        $this->userWith(Role::SUPER_ADMIN)->forceFill(['is_active' => false])->save();

        $this->assertSame(0, $this->bootstrap());
    }

    public function test_refuses_bad_input_and_creates_nothing(): void
    {
        $cases = [
            'same person' => [['--manager-email' => 'admin.satu@example.test'], self::SA_PASSWORD, self::MG_PASSWORD, 'two different people'],
            'missing password' => [[], null, self::MG_PASSWORD, BootstrapAdmins::SUPER_ADMIN_PASSWORD_ENV],
            'short password' => [[], 'pendek', self::MG_PASSWORD, 'password policy'],
            'same password' => [[], self::SA_PASSWORD, self::SA_PASSWORD, 'must differ'],
            'bad e-mail' => [['--manager-email' => 'bukan-email'], self::SA_PASSWORD, self::MG_PASSWORD, 'email is invalid'],
            'missing name' => [['--super-admin-name' => ''], self::SA_PASSWORD, self::MG_PASSWORD, 'name is invalid'],
        ];
        foreach ($cases as $label => [$options, $sa, $mg, $message]) {
            $this->assertSame(1, $this->bootstrap($options, $sa, $mg), $label);
            $this->assertStringContainsString($message, Artisan::output(), $label);
        }
        $this->assertSame(0, User::count());
    }

    public function test_refuses_an_e_mail_already_in_use(): void
    {
        User::factory()->create(['email' => 'manajer.satu@example.test']);

        $this->assertSame(1, $this->bootstrap());
        $this->assertStringContainsString('e-mails already exists', Artisan::output());
        $this->assertSame(1, User::count());
    }
}
