<?php

namespace App\Console\Commands;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Locations\Models\Location;
use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Enums\TripStatus;
use App\Domain\Requests\Enums\RequestStatus;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * `dms:remove-non-erp-locations`: clears the master locations that are not linked to the ERP (owner request
 * 2026-12-29): no `erp_partner_code`, or the made-up `ERP-<code>` that `SampleOperationsSeeder` gives its samples. One that nothing uses is deleted. One that only finished work points at is deactivated, so
 * the history stays whole. One that is still needed (home depot of a vehicle, the ERP home location, open requests or
 * trips) is left alone and named.
 *
 * Without `--confirm=<database name>` it only lists. On PostgreSQL it runs as the table owner: dms_app may not delete here.
 */
class RemoveNonErpLocations extends Command
{
    protected $signature = 'dms:remove-non-erp-locations {--confirm= : Name of the database to change; without it nothing changes}';

    protected $description = 'Delete the locations that are not from the ERP; used ones are deactivated or kept (owner role)';

    public function handle(): int
    {
        $database = basename((string) DB::connection()->getDatabaseName());
        $confirmed = $this->option('confirm') === $database;

        try {
            $rows = DB::transaction(function () use ($confirmed): Collection {
                $rows = $this->plan();
                if ($confirmed) {
                    $rows->each(fn (array $row) => $this->apply($row['location'], $row['action']));
                }

                return $rows;
            });
        } catch (Throwable $e) {
            report($e);
            $this->error("Failed, nothing changed: {$e->getMessage()}");

            return self::FAILURE;
        }

        $this->table(['Code', 'Name', 'Type', 'Action', 'Reason'], $rows->map(fn (array $row) => [
            $row['location']->code, $row['location']->name, $row['location']->type->value, $row['action'], $row['reason'],
        ])->all());
        $count = $rows->countBy('action');
        $linked = Location::query()->whereNotNull('erp_partner_code')->whereNotIn('id', $rows->pluck('location.id'))->orderBy('code')->get();
        $this->table(['From the ERP: code', 'Name', 'Type', 'ERP code'], $linked->map(fn (Location $l) => [$l->code, $l->name, $l->type->value, $l->erp_partner_code])->all());
        $this->line(sprintf('From the ERP (untouched): %d. Delete: %d. Deactivate: %d. Keep: %d.',
            $linked->count(), $count->get('delete', 0), $count->get('deactivate', 0), $count->get('keep', 0)));

        $this->line('ERP home location (always kept): '.(config('erp.home_location_code') ?: 'NOT SET HERE, check that the list keeps it'));

        if (! $confirmed) {
            $this->warn("Nothing changed. Back up first, then run again with --confirm={$database}");

            return $this->option('confirm') === null ? self::SUCCESS : self::INVALID;
        }
        $this->info('Done.');

        return self::SUCCESS;
    }

    /** @return Collection<int, array{location: Location, action: string, reason: string}> */
    private function plan(): Collection
    {
        $openRequests = array_column(array_filter(RequestStatus::cases(), fn (RequestStatus $s) => ! $s->isTerminal()), 'value');
        $stops = DB::table('request_locations')->join('distribution_requests', 'distribution_requests.id', '=', 'request_locations.distribution_request_id')
            ->whereIn('distribution_requests.status', $openRequests);
        $lines = DB::table('trip_loading_lines')->join('request_items', 'request_items.id', '=', 'trip_loading_lines.request_item_id')
            ->join('distribution_requests', 'distribution_requests.id', '=', 'request_items.distribution_request_id')
            ->whereIn('distribution_requests.status', $openRequests);
        $trips = DB::table('trips')->join('distribution_plans', 'distribution_plans.id', '=', 'trips.plan_id')
            ->whereNotIn('distribution_plans.status', [PlanStatus::Superseded->value, PlanStatus::Cancelled->value])
            ->whereNotIn('trips.status', [TripStatus::Closed->value, TripStatus::Cancelled->value]);

        $needed = [
            'home depot of a vehicle' => DB::table('vehicles')->pluck('home_depot_id'),
            'used by an open request' => $stops->pluck('request_locations.location_id')->concat($lines->pluck('trip_loading_lines.location_id')),
            'used by an open trip' => $trips->pluck('trips.loading_location_id'),
        ];
        $history = DB::table('request_locations')->pluck('location_id')->concat(DB::table('trips')->pluck('loading_location_id'))
            ->concat(DB::table('trip_loading_lines')->pluck('location_id'))->filter()->flip();
        $needed = array_map(fn (Collection $ids) => $ids->filter()->flip(), $needed);
        $home = config('erp.home_location_code');

        return Location::query()->where(fn ($q) => $q->whereNull('erp_partner_code')->orWhereRaw("erp_partner_code = 'ERP-' || code"))->orderBy('code')->lockForUpdate()->get()
            ->map(function (Location $location) use ($needed, $history, $home): array {
                $reasons = array_keys(array_filter($needed, fn (Collection $ids) => $ids->has($location->id)));
                if (is_string($home) && $home !== '' && $location->code === $home) {
                    $reasons[] = 'ERP_HOME_LOCATION_CODE';
                }

                return ['location' => $location] + match (true) {
                    $reasons !== [] => ['action' => 'keep', 'reason' => implode(', ', $reasons)],
                    $history->has($location->id) => ['action' => 'deactivate', 'reason' => 'finished requests or trips'],
                    default => ['action' => 'delete', 'reason' => 'not used'],
                };
            });
    }

    private function apply(Location $location, string $action): void
    {
        $before = ['code' => $location->code, 'name' => $location->name, 'is_active' => $location->is_active];
        if ($action === 'delete') {
            $location->delete();
            AuditLogger::record('location.deleted', $location, $before, null);
        } elseif ($action === 'deactivate' && $location->is_active) {
            $location->forceFill(['is_active' => false])->save();
            AuditLogger::record('location.deactivated', $location, $before, ['is_active' => false] + $before);
        }
    }
}
