<?php

namespace Tests\Feature\Admin;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Identity\Admin\Console\ResetPassword;
use App\Domain\Identity\Models\Role;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

/** Break-glass reset (`dms:reset-password`): password from the environment, must change at login, tokens revoked, audited. */
class ResetPasswordCommandTest extends AdminTestCase
{
    private const TEMP = 'Sungai-Biru-Deras-62';

    protected function tearDown(): void
    {
        putenv(ResetPassword::PASSWORD_ENV);
        unset($_SERVER[ResetPassword::PASSWORD_ENV]);
        parent::tearDown();
    }

    private function reset(string $username, ?string $password = self::TEMP, ?string $reason = 'Lupa kata sandi, permintaan pemilik'): int
    {
        $password === null ? putenv(ResetPassword::PASSWORD_ENV) : putenv(ResetPassword::PASSWORD_ENV."={$password}");

        return Artisan::call('dms:reset-password', array_filter(['username' => $username, '--reason' => $reason, '--force' => true], fn ($v) => $v !== null));
    }

    public function test_sets_a_temporary_password_revokes_tokens_and_audits(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $sa->forceFill(['username' => 'Admin.Satu', 'is_primary_super_admin' => true, 'must_change_password' => false])->save();
        $sa->createToken('web');
        $sa->createToken('web2');

        $this->assertSame(0, $this->reset('admin.satu'));

        $sa->refresh();
        $this->assertTrue(Hash::check(self::TEMP, $sa->password));
        $this->assertTrue($sa->must_change_password);
        $this->assertSame(0, $sa->tokens()->count());
        $audit = AuditLog::query()->where('action', ResetPassword::AUDIT_ACTION)->sole();
        $this->assertSame($sa->id, $audit->entity_id);
        $this->assertNull($audit->actor_user_id);
        $this->assertSame(2, $audit->after['tokensRevoked']);
        $this->assertStringNotContainsString(self::TEMP, json_encode($audit->after).Artisan::output(), 'the password is never stored or printed');
    }

    public function test_the_temporary_password_signs_in_and_must_be_changed(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $sa->forceFill(['username' => 'admin.dua'])->save();
        $this->reset('admin.dua');

        $token = $this->postJson('/api/v1/auth/login', ['username' => 'admin.dua', 'password' => self::TEMP])->assertOk()->json('token');

        // APR-0012: until it is changed, everything but the password change answers PASSWORD_CHANGE_REQUIRED.
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/requests/summary')->assertForbidden()->assertJsonPath('error.code', 'PASSWORD_CHANGE_REQUIRED');
    }

    public function test_refusals_change_nothing(): void
    {
        $user = $this->userWith(Role::MANAGER);
        $user->forceFill(['username' => 'manajer'])->save();
        $before = $user->password;
        $inactive = $this->userWith(Role::MANAGER);
        $inactive->forceFill(['username' => 'nonaktif', 'is_active' => false])->save();

        $this->assertSame(1, $this->reset('manajer', null), 'no password in the environment');
        $this->assertSame(1, $this->reset('manajer', 'pendek'), 'password policy');
        $this->assertSame(1, $this->reset('manajer', self::TEMP, 'singkat'), 'reason too short');
        $this->assertSame(1, $this->reset('nonaktif'), 'never reactivates');
        $this->assertSame(1, $this->reset('tidak.ada'), 'unknown user');

        $this->assertSame($before, $user->fresh()->password);
        $this->assertSame(0, AuditLog::query()->where('action', ResetPassword::AUDIT_ACTION)->count());
    }
}
