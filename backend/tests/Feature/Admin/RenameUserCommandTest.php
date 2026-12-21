<?php

namespace Tests\Feature\Admin;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Identity\Admin\Console\RenameUser;
use App\Domain\Identity\Models\Role;
use Illuminate\Support\Facades\Artisan;

/** `dms:rename-user`: audited login-name change by an operator; the user signs in with the new name. */
class RenameUserCommandTest extends AdminTestCase
{
    private function rename(string $from, string $to, ?string $reason = 'Nama pengguna diminta pemilik sistem'): int
    {
        return Artisan::call('dms:rename-user', array_filter(['from' => $from, 'to' => $to, '--reason' => $reason, '--force' => true], fn ($v) => $v !== null));
    }

    public function test_renames_audits_and_keeps_tokens(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $sa->forceFill(['username' => 'zafiza96', 'password' => 'Gunung-Tinggi-Hijau-55'])->save();
        $sa->createToken('web');

        $this->assertSame(0, $this->rename('Zafiza96', 'SuperAdmin'));

        $this->assertSame('superadmin', $sa->fresh()->username);
        $this->assertSame(1, $sa->tokens()->count(), 'tokens are bound to the id');
        $audit = AuditLog::query()->where('action', RenameUser::AUDIT_ACTION)->sole();
        $this->assertSame(['username' => 'zafiza96'], $audit->before);
        $this->assertSame('superadmin', $audit->after['username']);
        $this->assertNull($audit->actor_user_id);

        $this->postJson('/api/v1/auth/login', ['username' => 'superadmin', 'password' => 'Gunung-Tinggi-Hijau-55'])->assertOk();
        $this->postJson('/api/v1/auth/login', ['username' => 'zafiza96', 'password' => 'Gunung-Tinggi-Hijau-55'])->assertStatus(422);
    }

    public function test_refusals_change_nothing(): void
    {
        $a = $this->userWith(Role::MANAGER);
        $a->forceFill(['username' => 'manajer.a'])->save();
        $b = $this->userWith(Role::MANAGER);
        $b->forceFill(['username' => 'manager'])->save();
        $off = $this->userWith(Role::MANAGER);
        $off->forceFill(['username' => 'nonaktif', 'is_active' => false])->save();

        $this->assertSame(1, $this->rename('manajer.a', 'MANAGER'), 'taken, case-insensitively');
        $this->assertSame(1, $this->rename('manajer.a', 'ab'), 'too short');
        $this->assertSame(1, $this->rename('manajer.a', 'nama spasi'), 'invalid characters');
        $this->assertSame(1, $this->rename('manajer.a', 'manajer.b', 'singkat'), 'reason too short');
        $this->assertSame(1, $this->rename('nonaktif', 'aktif.lagi'), 'inactive');
        $this->assertSame(1, $this->rename('tidak.ada', 'siapa.pun'), 'unknown');

        $this->assertSame('manajer.a', $a->fresh()->username);
        $this->assertSame(0, AuditLog::query()->where('action', RenameUser::AUDIT_ACTION)->count());
    }
}
