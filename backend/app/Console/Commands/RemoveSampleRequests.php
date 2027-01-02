<?php

namespace App\Console\Commands;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Requests\Models\DistributionRequest;
use Illuminate\Console\Command;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * `dms:remove-sample-requests`: deletes the made-up requests of `SampleOperationsSeeder` (owner request 2027-01-02),
 * with their lines, locations and warnings. A sample is a manual request that still carries both marks of the seeder:
 * channel reference `CONTOH-REF-…` and business reference `…-CONTOH-…`. One that was planned, got a follow-up request or
 * an attachment was really used: it is kept and named. The audit log stays.
 *
 * Their approval records go too, by explicit owner decision (2027-01-02). That table is protected (migration 021), so the
 * owner path opens for exactly these rows and closes again before anything else is deleted.
 *
 * Without `--confirm=<database name>` it does the same work and rolls it back. On PostgreSQL it runs as the table owner.
 */
class RemoveSampleRequests extends Command
{
    protected $signature = 'dms:remove-sample-requests {--confirm= : Name of the database to change; without it nothing changes}';

    protected $description = 'Delete the sample requests (CONTOH-REF-…); used ones are kept (owner role)';

    public function handle(): int
    {
        $database = basename((string) DB::connection()->getDatabaseName());
        $confirmed = $this->option('confirm') === $database;

        try {
            DB::beginTransaction();
            $rows = $this->plan();
            $rows->whereNull('keep')->each(fn (array $row) => $this->remove($row['request']));
            $left = DistributionRequest::query()->count();
            $confirmed ? DB::commit() : DB::rollBack();
        } catch (Throwable $e) {
            DB::rollBack();
            report($e);
            $this->error("Failed, nothing changed: {$e->getMessage()}");

            return self::FAILURE;
        }

        $this->table(['Request', 'Status', 'Reference', 'Requester', 'Approvals', 'Action', 'Reason'], $rows->map(fn (array $row) => [
            $row['request']->code, $row['request']->status->value, $row['request']->channel_ref, $row['request']->requester_name, $row['approvals'],
            $row['keep'] === null ? 'delete' : 'keep', $row['keep'] ?? 'sample, never used',
        ])->all());
        $deleted = $rows->whereNull('keep')->count();
        $this->line(sprintf('Delete: %d. Keep: %d. Requests left afterwards: %d.', $deleted, $rows->count() - $deleted, $left));

        if (! $confirmed) {
            $this->warn("Nothing changed. Back up first, then run again with --confirm={$database}");

            return $this->option('confirm') === null ? self::SUCCESS : self::INVALID;
        }
        $this->info('Done.');

        return self::SUCCESS;
    }

    /** @return Collection<int, array{request: DistributionRequest, keep: ?string, approvals: int}> */
    private function plan(): Collection
    {
        return DistributionRequest::query()->where('source', 'manual')
            ->where('channel_ref', 'like', 'CONTOH-REF-%')->where('business_ref_no', 'like', '%-CONTOH-%')
            ->orderBy('code')->lockForUpdate()->get()
            ->map(fn (DistributionRequest $request): array => ['request' => $request, 'keep' => $this->usedBy($request), 'approvals' => $this->approvals($request)->count()]);
    }

    private function usedBy(DistributionRequest $request): ?string
    {
        $in = fn (string $table, string $column = 'distribution_request_id'): bool => DB::table($table)->where($column, $request->id)->exists();

        return match (true) {
            $in('shipments') || $in('trip_jobs') || $in('trip_loading_lines', 'purchase_request_id') => 'in a distribution plan',
            $in('distribution_requests', 'follow_up_of_id') => 'has a follow-up request',
            $in('request_attachments') => 'has an attachment',
            default => null,
        };
    }

    private function remove(DistributionRequest $request): void
    {
        $before = ['code' => $request->code, 'status' => $request->status->value, 'channel_ref' => $request->channel_ref, 'requester_name' => $request->requester_name];
        $before['approvals'] = $this->approvals($request)->orderBy('decided_at')->get(['approver_user_id', 'action', 'decided_at'])->all();
        $this->horizon(now('UTC')->subSeconds(10)->format('Y-m-d H:i:s')); // slightly in the past: the guard compares with the start of the transaction
        $this->approvals($request)->delete();
        $this->horizon('');
        $request->delete(); // lines, locations and warnings go with it (foreign keys)
        AuditLogger::record('request.sample_deleted', $request, $before, null);
    }

    private function approvals(DistributionRequest $request): Builder
    {
        return DB::table('request_approvals')->where('distribution_request_id', $request->id);
    }

    /** The owner path of migration 021, for this transaction only. */
    private function horizon(string $until): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::select("select set_config('dms.retention_horizon', ?, true)", [$until]);
        }
    }
}
