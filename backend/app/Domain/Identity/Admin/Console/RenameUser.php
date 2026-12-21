<?php

namespace App\Domain\Identity\Admin\Console;

use App\Domain\Audit\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Operator command to change a login name. The admin screens treat the username as fixed once created (APR-0018), so
 * a rename is a deliberate, audited operator action, run through a job like `dms:reset-password`.
 *
 * - Same rules as creating a user: 3–60 characters of [a-z0-9._-], unique case-insensitively.
 * - Active users only. Tokens stay valid: they are bound to the user id, not the name.
 * - One audit row `user.username_changed` (no actor: nobody is signed in) with the old and new name and the reason,
 *   plus a `security` log line, in the same transaction as the change.
 */
class RenameUser extends Command
{
    public const AUDIT_ACTION = 'user.username_changed';

    protected $signature = 'dms:rename-user
        {from : Current username}
        {to : New username}
        {--reason= : Why the rename is needed (required, at least 10 characters, recorded in the audit log)}
        {--force : Do not ask for confirmation}';

    protected $description = 'Change the login name of an active user (audited); the user signs in with the new name from then on';

    public function handle(): int
    {
        $reason = trim((string) $this->option('reason'));
        if (mb_strlen($reason) < 10) {
            $this->error('Refused: --reason is required (at least 10 characters).');

            return self::FAILURE;
        }

        $from = mb_strtolower(trim((string) $this->argument('from')));
        $to = mb_strtolower(trim((string) $this->argument('to')));
        if (preg_match('/^[a-z0-9._-]{3,60}$/', $to) !== 1) {
            $this->error('Refused: the new username must be 3-60 characters of a-z, 0-9, ".", "_" or "-".');

            return self::FAILURE;
        }

        $user = User::query()->whereRaw('lower(username) = ?', [$from])->first();
        if ($user === null || ! $user->is_active) {
            $this->error('Refused: no active user with that username.');

            return self::FAILURE;
        }
        if ($from === $to) {
            $this->info('Nothing to do: the username is already '.$to.'.');

            return self::SUCCESS;
        }
        if (User::query()->whereRaw('lower(username) = ?', [$to])->exists()) {
            $this->error('Refused: the new username is already taken.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm("Rename {$user->username} to {$to}?")) {
            $this->warn('Aborted, nothing changed.');

            return self::FAILURE;
        }

        $old = (string) $user->username;
        DB::transaction(function () use ($user, $old, $to, $reason) {
            $user->forceFill(['username' => $to])->save();
            AuditLog::create([
                'actor_user_id' => null,
                'action' => self::AUDIT_ACTION,
                'entity_type' => 'user',
                'entity_id' => $user->id,
                'before' => ['username' => $old],
                'after' => ['username' => $to, 'reason' => $reason],
                'ip' => null,
                'user_agent' => 'artisan dms:rename-user',
            ]);
        });

        Log::channel('security')->warning('security.username_changed', ['event' => self::AUDIT_ACTION, 'user_id' => $user->id]);
        $this->info("Renamed {$old} to {$to}.");

        return self::SUCCESS;
    }
}
