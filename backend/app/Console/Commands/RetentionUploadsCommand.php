<?php

namespace App\Console\Commands;

use App\Support\RetentionPolicy;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * `dms:retention-uploads`: deletes photos (`retention.photos_days`) and signatures (`retention.signatures_days`) of
 * closed trips once `received_at` is past the horizon. `field_uploads` is delete-guarded: this only works as the
 * table owner (migration 021). Rows go first (one transaction with the audit row); files are removed after the
 * commit, so a failure leaves an orphan file, never a row pointing at nothing. Counts only in the audit row.
 */
class RetentionUploadsCommand extends RetentionCommand
{
    protected $signature = 'dms:retention-uploads';

    protected $description = 'Delete field photos and signatures of closed trips past their retention horizon (owner role)';

    private const KINDS = ['photo' => 'photos_days', 'signature' => 'signatures_days'];

    public function handle(): int
    {
        $status = self::SUCCESS;
        foreach (self::KINDS as $kind => $key) {
            $horizon = RetentionPolicy::horizon($key);
            if ($horizon === null) {
                $this->noPolicy($key);

                continue;
            }

            try {
                $paths = [];
                $counts = $this->inRetentionTransaction($horizon, "retention.{$kind}s_deleted", function ($db) use ($kind, $horizon, &$paths) {
                    $rows = $db->table('field_uploads')
                        ->where('kind', $kind)
                        ->where('received_at', '<', $horizon->format('Y-m-d H:i:s'))
                        ->whereIn('trip_id', $db->table('trips')->select('id')->whereIn('status', config('retention.closed_trip_statuses')))
                        ->get(['id', 'storage_path']);
                    $deleted = 0;
                    foreach ($rows->chunk(200) as $chunk) {
                        $deleted += $db->table('field_uploads')->whereIn('id', $chunk->pluck('id')->all())->delete();
                    }
                    $paths = $rows->pluck('storage_path')->all();

                    return ['rows' => $deleted];
                });
            } catch (Throwable $e) {
                $status = $this->retentionFailed($e, "Deleting {$kind}s");

                continue;
            }

            $files = 0;
            foreach ($paths as $path) {
                if (is_string($path) && $path !== '' && Storage::disk('local')->delete($path)) {
                    $files++;
                }
            }
            $this->info("{$kind}s: {$counts['rows']} rows, {$files} files deleted.");
        }

        return $status;
    }
}
