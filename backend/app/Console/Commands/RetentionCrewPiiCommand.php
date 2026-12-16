<?php

namespace App\Console\Commands;

use App\Support\RetentionPolicy;
use Throwable;

/**
 * `dms:retention-crew-pii`: erases the PII of crew members who left (`is_active` false) more than
 * `retention.crew_pii_days` ago (proposal: employment end + 12 months). The row stays (trips and history reference it);
 * license_no, id_number, phone, license_class and license_expires_on become NULL, the name becomes a placeholder.
 * There is no employment-end column: `updated_at` of an inactive member is the clock (open question in the T-085 row).
 * crew_members is not append-only, so the app role may run it; the audit row carries ids and counts, no PII.
 */
class RetentionCrewPiiCommand extends RetentionCommand
{
    protected $signature = 'dms:retention-crew-pii';

    protected $description = 'Erase PII of inactive crew members past the retention horizon';

    private const PII = ['license_no', 'id_number', 'phone', 'license_class', 'license_expires_on'];

    public function handle(): int
    {
        $horizon = RetentionPolicy::horizon('crew_pii_days');
        if ($horizon === null) {
            return $this->noPolicy('crew_pii_days');
        }

        try {
            $counts = $this->inRetentionTransaction($horizon, 'retention.crew_pii_erased', function ($db) use ($horizon) {
                $due = $db->table('crew_members')
                    ->where('is_active', false)
                    ->where('updated_at', '<', $horizon->format('Y-m-d H:i:s'))
                    ->where(function ($q) {
                        foreach (self::PII as $column) {
                            $q->orWhereNotNull($column);
                        }
                        $q->orWhere('name', '<>', 'Former crew member');
                    });
                $ids = (clone $due)->pluck('id')->all();
                $erased = 0;
                foreach (array_chunk($ids, 200) as $chunk) {
                    $erased += $db->table('crew_members')->whereIn('id', $chunk)->update(
                        array_fill_keys(self::PII, null) + ['name' => 'Former crew member']
                    );
                }

                return ['crew_members' => $erased];
            });
        } catch (Throwable $e) {
            return $this->retentionFailed($e, 'Erasing crew PII');
        }

        $this->info("Crew PII erased for {$counts['crew_members']} members.");

        return self::SUCCESS;
    }
}
