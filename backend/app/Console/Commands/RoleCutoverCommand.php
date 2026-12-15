<?php

namespace App\Console\Commands;

use App\Domain\Identity\Cutover\CutoverRefused;
use App\Domain\Identity\Cutover\RoleCutover;
use App\Domain\Identity\Cutover\RoleCutoverRollback;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * T-054: migration 020, the role cutover (DATABASE-SCHEMA 13.3) and its rollback. Runs in maintenance mode only.
 *
 *   php artisan down
 *   php artisan dms:role-cutover --batch=cr-0001-cutover --super-admins=a@x.id,b@x.id
 *   php artisan up
 * Rollback (as the DB owner, maintenance mode): dms:role-cutover --rollback --batch=... --reason="..."
 */
class RoleCutoverCommand extends Command
{
    protected $signature = 'dms:role-cutover
        {--batch=cr-0001-cutover : Label of the signed-off role_migration_batches row}
        {--super-admins= : Comma separated emails of the signed list: users who become super_admin (cutover only)}
        {--rollback : Undo an applied cutover instead of running it}
        {--reason= : Why the rollback is run (required with --rollback, recorded in the audit log)}
        {--force : Do not ask for confirmation}';

    protected $description = 'Role cutover (migration 020): seven steps in one transaction in maintenance mode, or --rollback. Needs both sign-offs, two Managers and two Super Admins.';

    public function handle(RoleCutover $cutover, RoleCutoverRollback $rollback): int
    {
        $forced = (bool) $this->option('force');
        $label = (string) $this->option('batch');

        try {
            if ($this->option('rollback')) {
                if (! $forced && ! $this->confirm("Roll back the role cutover of batch {$label}? Every post-cutover role grant is removed and all users are logged out.")) {
                    $this->warn('Aborted, nothing changed.');

                    return self::FAILURE;
                }
                $report = $rollback->run($label, (string) $this->option('reason'), $forced);
                $this->printRollback($report);

                return self::SUCCESS;
            }

            $emails = array_filter(array_map('trim', explode(',', (string) $this->option('super-admins'))));
            if (! $forced && ! $this->confirm("Apply the role cutover of batch {$label}? All users are logged out and roles are remapped.")) {
                $this->warn('Aborted, nothing changed.');

                return self::FAILURE;
            }
            $report = $cutover->run($label, $emails, $forced);
            $this->printCutover($report);

            return self::SUCCESS;
        } catch (CutoverRefused $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        } catch (Throwable $e) {
            // No SQL and no bound values on the console or in the log: class and a fixed text only (F7).
            Log::error('role cutover failed and was rolled back', ['exception' => $e::class, 'batch' => $label]);
            $this->error('Failed and rolled back, nothing changed: '.$e::class.'. Details are not printed (they may hold SQL and ids); see the application log for the class.');

            return self::FAILURE;
        }
    }

    /** @param  array<string, mixed>  $r */
    private function printCutover(array $r): void
    {
        $this->info("Role cutover applied for batch {$r['batch']}: {$r['grants']} grant(s), ".count($r['users']).' user(s) changed, '.count($r['deactivated']).' deactivated, '
            ."{$r['tokens_deleted']} token(s) and {$r['sessions_deleted']} session(s) deleted, {$r['permissions_stripped']} retired permission row(s) stripped.");
        $this->line('Report for the sign-off (old roles to new roles):');
        $this->table(['User', 'Email', 'Old roles', 'New roles', 'Deactivated'], array_map(
            fn ($u) => [$u['name'], $u['email'], implode(', ', $u['old']) ?: '-', implode(', ', $u['new']) ?: '-', $u['deactivated'] ? 'yes' : 'no'],
            $r['users']
        ));
        $multi = array_filter($r['users'], fn ($u) => count($u['old']) > 1);
        $this->line('Users who held more than one role before: '.($multi === [] ? 'none' : implode(', ', array_map(fn ($u) => $u['email'], $multi))));
        $this->warn('Next: php artisan up. dist_admin is not assigned; Super Admins assign it after the cutover.');
    }

    /** @param  array<string, mixed>  $r */
    private function printRollback(array $r): void
    {
        $this->info("Role cutover rolled back for batch {$r['batch']}: {$r['grants_removed']} grant(s) removed, {$r['users_restored']} user(s) restored ({$r['roles_restored']} role row(s)), "
            ."{$r['permissions_restored']} permission row(s) restored, {$r['tokens_deleted']} token(s) and {$r['sessions_deleted']} session(s) deleted, {$r['requests_cancelled']} pending change(s) cancelled.");
        $this->line('Users created after the cutover (no role, no token, deactivated):');
        $this->table(['User', 'Email'], array_map(fn ($u) => [$u['name'], $u['email']], $r['post_cutover_users']));
        $this->line('Users REACTIVATED (deactivated by the cutover, active again): '.($r['reactivated'] === [] ? 'none' : implode(', ', $r['reactivated'])));
        $this->warn('Users deactivated since the cutover (leavers) are KEPT inactive, review before php artisan up: '.($r['leavers_kept_inactive'] === [] ? 'none' : implode(', ', $r['leavers_kept_inactive'])));
        $this->warn("Restored role rows that lose granted_by/granted_at (the snapshot does not hold them): {$r['restored_rows_losing_grant_metadata']}.");
    }
}
