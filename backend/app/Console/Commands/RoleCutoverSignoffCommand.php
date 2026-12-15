<?php

namespace App\Console\Commands;

use App\Domain\Identity\Cutover\CutoverRefused;
use App\Domain\Identity\Cutover\RoleCutoverSignoff;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

/** T-054 (F2): owner-run. Creates the cutover batch, records both sign-offs and binds the signed Super Admin list by SHA-256. */
class RoleCutoverSignoffCommand extends Command
{
    protected $signature = 'dms:role-cutover-signoff
        {--batch=cr-0001-cutover : Label of the batch to create or complete}
        {--manager= : Email of the signing Manager}
        {--super-admin= : Email of the signing Super Admin (must be on the list)}
        {--super-admins= : Comma separated emails of the signed list}';

    protected $description = 'Create the role cutover batch and record the Manager and Super Admin sign-offs with the SHA-256 of the signed Super Admin list (run as the DB owner).';

    public function handle(RoleCutoverSignoff $signoff): int
    {
        try {
            $r = $signoff->run((string) $this->option('batch'), (string) $this->option('manager'), (string) $this->option('super-admin'),
                explode(',', (string) $this->option('super-admins')));
            $this->info("Batch {$r['batch']} signed off for ".count($r['list']).' Super Admin(s). SHA-256 of the signed list: '.$r['sha256']);

            return self::SUCCESS;
        } catch (CutoverRefused $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        } catch (Throwable $e) {
            Log::error('role cutover sign-off failed', ['exception' => $e::class]);
            $this->error('Failed, nothing changed: '.$e::class.'. See the application log.');

            return self::FAILURE;
        }
    }
}
