<?php

namespace App\Console\Commands;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Locations\Models\Location;
use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Enums\TripStatus;
use App\Domain\Requests\Enums\RequestStatus;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

/**
 * `dms:remove-non-erp-locations`: clears the master locations that are not linked to the ERP (owner request
 * 2026-12-29): no `erp_partner_code`, or the made-up `ERP-<code>` that `SampleOperationsSeeder` gives its samples. One that nothing uses is deleted. One that only finished work points at is deactivated, so
 * the history stays whole. One that is still needed (home depot of a vehicle, the ERP home location, open requests or
 * trips) is left alone and named.
 *
 * `--move` hands the vehicles, stops, trips and loading lines of a location over to an ERP one first, so that it can go.
 *
 * Without `--confirm=<database name>` it does the same work and rolls it back, so the list is what would really happen. On PostgreSQL it runs as the table owner: dms_app may not delete here.
 */
class RemoveNonErpLocations extends Command
{
    protected $signature = 'dms:remove-non-erp-locations
        {--move= : First give the work of a location to an ERP one, e.g. GDG-1:GUDANG-1,GDG-2:GUDANG-2}
        {--confirm= : Name of the database to change; without it nothing changes}';

    protected $description = 'Delete the locations that are not from the ERP; used ones are deactivated or kept (owner role)';

    public function handle(): int
    {
        $database = basename((string) DB::connection()->getDatabaseName());
        $confirmed = $this->option('confirm') === $database;

        try {
            DB::beginTransaction();
            $moved = $this->moves()->map(fn (array $pair) => $this->move(...$pair));
            $rows = $this->plan();
            $rows->each(fn (array $row) => $this->apply($row['location'], $row['action']));
            $confirmed ? DB::commit() : DB::rollBack();
        } catch (Throwable $e) {
            DB::rollBack();
            report($e);
            $this->error("Failed, nothing changed: {$e->getMessage()}");

            return self::FAILURE;
        }

        if ($moved->isNotEmpty()) {
            $this->table(['Moved from', 'To', 'Vehicles', 'Stops (open)', 'Stops (finished)', 'Trips', 'Loading lines', 'Address of the new one', 'Coordinates'], $moved->all());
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

    /** @return Collection<int, array{Location, Location}> from, to */
    private function moves(): Collection
    {
        return collect(explode(',', (string) $this->option('move')))->map(fn (string $pair) => trim($pair))->filter()->values()->map(function (string $pair): array {
            [$from, $to] = array_pad(array_map(trim(...), explode(':', $pair, 2)), 2, '');
            $source = $this->notFromErp()->where('code', $from)->lockForUpdate()->first();
            $target = Location::query()->where('code', $to)->whereNotIn('id', $this->notFromErp()->select('id'))->where('is_active', true)->lockForUpdate()->first();
            if ($source === null || $target === null || $source->type !== $target->type) {
                throw new InvalidArgumentException("--move {$pair}: needs a location that is not from the ERP and an active ERP location of the same type");
            }

            return [$source, $target];
        });
    }

    /** @return list<int|string> the row for the table */
    private function move(Location $from, Location $to): array
    {
        $open = DB::table('request_locations')->where('location_id', $from->id)
            ->whereIn('distribution_request_id', DB::table('distribution_requests')->whereIn('status', $this->openRequests())->select('id'))->pluck('id');
        $openTrips = $this->openTrips()->where('trips.loading_location_id', $from->id)->pluck('trips.id');

        // Open work shows the new place everywhere; finished work keeps the words of its time and only the link moves.
        DB::table('request_locations')->whereIn('id', $open)->update([
            'location_name' => $to->name, 'address' => $to->address, 'lat' => $to->latitude, 'lng' => $to->longitude, 'contact_name' => null, 'contact_phone' => null,
        ]);
        DB::table('trip_stops')->whereIn('request_location_id', $open)->where('label', $from->name)->update(['label' => $to->name]);
        DB::table('trips')->whereIn('id', $openTrips)->where('loading_point', $from->name)->update(['loading_point' => $to->name]);

        $count = [
            'vehicles' => DB::table('vehicles')->where('home_depot_id', $from->id)->update(['home_depot_id' => $to->id]),
            'open_stops' => $open->count(),
            'finished_stops' => DB::table('request_locations')->where('location_id', $from->id)->update(['location_id' => $to->id]) - $open->count(),
            'trips' => DB::table('trips')->where('loading_location_id', $from->id)->update(['loading_location_id' => $to->id]),
            'loading_lines' => DB::table('trip_loading_lines')->where('location_id', $from->id)->update(['location_id' => $to->id]),
        ];
        AuditLogger::record('location.work_moved', $from, ['code' => $from->code], ['code' => $to->code] + $count);

        return [$from->code, "{$to->code} ({$to->name})", ...array_values($count), $to->address, $to->latitude === null ? 'NOT SET' : 'set'];
    }

    /** @return Builder<Location> */
    private function notFromErp(): Builder
    {
        return Location::query()->where(fn ($q) => $q->whereNull('erp_partner_code')->orWhereRaw("erp_partner_code = 'ERP-' || code"));
    }

    /** @return list<string> */
    private function openRequests(): array
    {
        return array_values(array_map(fn (RequestStatus $s) => $s->value, array_filter(RequestStatus::cases(), fn (RequestStatus $s) => ! $s->isTerminal())));
    }

    private function openTrips(): QueryBuilder
    {
        return DB::table('trips')->join('distribution_plans', 'distribution_plans.id', '=', 'trips.plan_id')
            ->whereNotIn('distribution_plans.status', [PlanStatus::Superseded->value, PlanStatus::Cancelled->value])
            ->whereNotIn('trips.status', [TripStatus::Closed->value, TripStatus::Cancelled->value]);
    }

    /** @return Collection<int, array{location: Location, action: string, reason: string}> */
    private function plan(): Collection
    {
        $openRequests = $this->openRequests();
        $stops = DB::table('request_locations')->join('distribution_requests', 'distribution_requests.id', '=', 'request_locations.distribution_request_id')
            ->whereIn('distribution_requests.status', $openRequests);
        $lines = DB::table('trip_loading_lines')->join('request_items', 'request_items.id', '=', 'trip_loading_lines.request_item_id')
            ->join('distribution_requests', 'distribution_requests.id', '=', 'request_items.distribution_request_id')
            ->whereIn('distribution_requests.status', $openRequests);

        $needed = [
            'home depot of a vehicle' => DB::table('vehicles')->pluck('home_depot_id'),
            'used by an open request' => $stops->pluck('request_locations.location_id')->concat($lines->pluck('trip_loading_lines.location_id')),
            'used by an open trip' => $this->openTrips()->pluck('trips.loading_location_id'),
        ];
        $history = DB::table('request_locations')->pluck('location_id')->concat(DB::table('trips')->pluck('loading_location_id'))
            ->concat(DB::table('trip_loading_lines')->pluck('location_id'))->filter()->flip();
        $needed = array_map(fn (Collection $ids) => $ids->filter()->flip(), $needed);
        $home = config('erp.home_location_code');

        return $this->notFromErp()->orderBy('code')->lockForUpdate()->get()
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
