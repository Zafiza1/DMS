<?php

namespace App\Domain\Identity\Admin\Console;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Identity\Auth\PasswordPolicy;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * Break-glass password reset for an operator with shell or job access (e.g. the primary Super Admin, whom no other
 * admin may change under APR-0018, forgot the password).
 *
 * - The temporary password comes from the environment (DMS_RESET_PASSWORD, a secret mounted on a Cloud Run Job
 *   execution), never from an argument or the output: both end up in Cloud Logging. It must pass PasswordPolicy.
 * - The user must change it at the next login (`must_change_password`), and every token of the user is revoked.
 * - Active users only: a reset never reactivates an account.
 * - One audit row `user.password_reset_break_glass` (no actor: nobody is signed in) with the reason, plus a
 *   `security` log line, in the same transaction as the change.
 */
class ResetPassword extends Command
{
    public const PASSWORD_ENV = 'DMS_RESET_PASSWORD';

    public const AUDIT_ACTION = 'user.password_reset_break_glass';

    protected $signature = 'dms:reset-password
        {username : Login name of the user}
        {--reason= : Why the reset is needed (required, at least 10 characters, recorded in the audit log)}
        {--force : Do not ask for confirmation}';

    protected $description = 'Break-glass: set a temporary password (from DMS_RESET_PASSWORD) that must be changed at the next login, revoke all tokens of the user, audit it';

    public function handle(): int
    {
        $reason = trim((string) $this->option('reason'));
        if (mb_strlen($reason) < 10) {
            $this->error('Refused: --reason is required (at least 10 characters).');

            return self::FAILURE;
        }

        $username = mb_strtolower(trim((string) $this->argument('username')));
        $user = User::query()->whereRaw('lower(username) = ?', [$username])->first();
        if ($user === null || ! $user->is_active) {
            $this->error('Refused: no active user with that username.');

            return self::FAILURE;
        }

        $password = (string) (getenv(self::PASSWORD_ENV) ?: ($_SERVER[self::PASSWORD_ENV] ?? ''));
        $check = Validator::make(['password' => $password], ['password' => array_merge(['required', 'string'], PasswordPolicy::rules((string) ($user->email ?? $user->username)))]);
        if ($check->fails()) {
            $this->error('Refused: '.self::PASSWORD_ENV.' is missing or does not meet the password policy.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm("Reset the password of {$user->username} and log the user out everywhere?")) {
            $this->warn('Aborted, nothing changed.');

            return self::FAILURE;
        }

        $revoked = DB::transaction(function () use ($user, $password, $reason) {
            $user->forceFill(['password' => $password, 'must_change_password' => true])->save();
            $revoked = $user->tokens()->delete();
            AuditLog::create([
                'actor_user_id' => null,
                'action' => self::AUDIT_ACTION,
                'entity_type' => 'user',
                'entity_id' => $user->id,
                'before' => null,
                'after' => ['mustChangePassword' => true, 'tokensRevoked' => $revoked, 'reason' => $reason],
                'ip' => null,
                'user_agent' => 'artisan dms:reset-password',
            ]);

            return $revoked;
        });

        Log::channel('security')->warning('security.password_reset_break_glass', ['event' => self::AUDIT_ACTION, 'user_id' => $user->id, 'tokens_revoked' => $revoked]);
        $this->info("Temporary password set for {$user->username}; it must be changed at the next login. Revoked {$revoked} token(s).");

        return self::SUCCESS;
    }
}
