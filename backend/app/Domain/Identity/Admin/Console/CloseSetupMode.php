<?php

namespace App\Domain\Identity\Admin\Console;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Identity\Admin\Services\SetupMode;
use App\Domain\Identity\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * One-time, audited close of setup mode (SECURITY-PLAN 4.5, SOD-08, SR-77). After it, `LAST_PRIVILEGED_ROLE` is a hard 409.
 * Run by devops with Manager and Super Admin sign-off, named by e-mail; the two signers must be different people. No API route calls this or reopens setup mode.
 */
class CloseSetupMode extends Command
{
    protected $signature = 'dms:close-setup-mode
        {--manager-signoff= : E-mail of the active Manager who signed off}
        {--super-admin-signoff= : E-mail of the active Super Admin who signed off}';

    protected $description = 'Close setup mode for good: needs two active Super Admins and two active Managers and both sign-offs (SOD-08)';

    public function handle(): int
    {
        // Read the flag table directly: SetupMode::isClosed() fails closed on a read error, which here would print
        // "already closed" with exit 0 when migration 023 is missing (SEC-T053-16).
        try {
            $alreadyClosed = SetupMode::readFlag();
        } catch (Throwable $e) {
            $this->error('Refused: the setup_mode_closures table cannot be read. Is migration 023 applied? ('.$e->getMessage().')');

            return self::FAILURE;
        }
        if ($alreadyClosed) {
            $this->info('Setup mode is already closed. Nothing changed.');

            return self::SUCCESS;
        }

        $manager = $this->signer((string) $this->option('manager-signoff'), Role::MANAGER);
        $superAdmin = $this->signer((string) $this->option('super-admin-signoff'), Role::SUPER_ADMIN);
        if ($manager === null || $superAdmin === null) {
            $this->error('Refused: --manager-signoff and --super-admin-signoff must name an active Manager and an active Super Admin.');

            return self::FAILURE;
        }
        if ($manager->id === $superAdmin->id) {
            // Two-person sign-off (SOD-08): one person who holds both roles may not sign twice. Owner default, review fix notes T-053.
            $this->error('Refused: the two sign-offs must be two different people.');

            return self::FAILURE;
        }

        $closed = DB::transaction(function () use ($manager, $superAdmin) {
            // Lock the two role rows so the head-count cannot move between the check and the flag insert; flag and audit row commit together.
            Role::whereIn('code', [Role::SUPER_ADMIN, Role::MANAGER])->orderBy('code')->lockForUpdate()->get();
            if (SetupMode::isClosed()) {
                return false;
            }
            $counts = [Role::SUPER_ADMIN => $this->holders(Role::SUPER_ADMIN), Role::MANAGER => $this->holders(Role::MANAGER)];
            if ($counts[Role::SUPER_ADMIN] < 2 || $counts[Role::MANAGER] < 2) {
                $this->error(sprintf('Refused: needs at least 2 active Super Admins and 2 active Managers (now %d and %d).', $counts[Role::SUPER_ADMIN], $counts[Role::MANAGER]));

                return null;
            }

            DB::table('setup_mode_closures')->insert([
                'id' => 1,
                'closed_at' => now(),
                'manager_signoff_id' => $manager->id,
                'super_admin_signoff_id' => $superAdmin->id,
                'super_admin_count' => $counts[Role::SUPER_ADMIN],
                'manager_count' => $counts[Role::MANAGER],
            ]);
            AuditLog::create([
                'actor_user_id' => null,
                'action' => SetupMode::AUDIT_ACTION,
                'entity_type' => 'system',
                'entity_id' => null,
                'before' => null,
                'after' => [
                    'at' => now()->toIso8601String(),
                    'superAdmins' => $counts[Role::SUPER_ADMIN],
                    'managers' => $counts[Role::MANAGER],
                    'managerSignoff' => $manager->id,
                    'superAdminSignoff' => $superAdmin->id,
                ],
                'ip' => null,
                'user_agent' => 'artisan dms:close-setup-mode',
            ]);

            return true;
        });

        if ($closed === null) {
            return self::FAILURE;
        }
        $this->info($closed ? 'Setup mode closed. LAST_PRIVILEGED_ROLE is now a hard 409.' : 'Setup mode is already closed. Nothing changed.');

        return self::SUCCESS;
    }

    private function signer(string $email, string $role): ?User
    {
        if ($email === '') {
            return null;
        }

        return User::query()->where('email', mb_strtolower(trim($email)))->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->where('roles.code', $role)->whereNull('roles.retired_at'))
            ->first();
    }

    private function holders(string $role): int
    {
        return User::query()->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->where('roles.code', $role)->whereNull('roles.retired_at'))
            ->count();
    }
}
