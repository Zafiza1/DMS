<?php

namespace App\Console\Commands;

use App\Domain\Audit\Models\AuditLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** T-038: purge every API token and web session (run before migration 018a, and for the role cutover). */
class RevokeAllTokens extends Command
{
    protected $signature = 'dms:revoke-all-tokens {--force : Do not ask for confirmation} {--reason= : Why the revocation is run (recorded in the audit log)}';

    protected $description = 'Delete all personal access tokens and all sessions (every user must log in again) and audit the counts. Runbook order: php artisan down, dms:revoke-all-tokens, migrate, php artisan up';

    public function handle(): int
    {
        if (! app()->isDownForMaintenance()) {
            $this->warn('The application is not in maintenance mode: users can log in again before the migration. Runbook: php artisan down, revoke, migrate, php artisan up.');
        }
        if (config('session.driver') !== 'database') {
            $this->warn('session.driver is "'.config('session.driver').'", not "database": purging the sessions table does not log anyone out of those sessions.');
        }

        if (! $this->option('force') && ! $this->confirm('This logs out every user: all tokens and sessions will be deleted. Continue?')) {
            $this->warn('Aborted, nothing deleted.');

            return self::FAILURE;
        }

        $forced = (bool) $this->option('force');
        $reason = $this->option('reason');
        $operator = get_current_user() ?: (getenv('USERNAME') ?: getenv('USER') ?: 'unknown');
        $host = gethostname() ?: 'unknown';

        [$tokens, $sessions] = DB::transaction(function () use ($forced, $reason, $operator, $host) {
            $tokens = DB::table('personal_access_tokens')->delete();
            $sessions = Schema::hasTable('sessions') ? DB::table('sessions')->delete() : 0;

            // Counts only, never token values. The audit row commits with the deletion.
            AuditLog::create([
                'action' => 'auth.revoke_all_tokens',
                'entity_type' => 'personal_access_token',
                'after' => [
                    'tokens_deleted' => $tokens,
                    'sessions_deleted' => $sessions,
                    'operator' => $operator,
                    'host' => $host,
                    'forced' => $forced,
                    'reason' => $reason,
                ],
            ]);

            return [$tokens, $sessions];
        });

        $this->info("Revoked {$tokens} token(s) and {$sessions} session(s).");

        return self::SUCCESS;
    }
}
