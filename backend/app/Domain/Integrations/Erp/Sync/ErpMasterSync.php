<?php

namespace App\Domain\Integrations\Erp\Sync;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Integrations\Erp\Dto\ErpDocument;
use App\Domain\Integrations\Erp\Dto\ErpEmployee;
use App\Domain\Integrations\Erp\Dto\ErpWarehouse;
use App\Domain\Integrations\Erp\ErpAdapterResolver;
use App\Domain\Integrations\Erp\ErpOrderAuthorSource;
use App\Domain\Integrations\Erp\ErpOrganizationSource;
use App\Domain\Integrations\Erp\ErpWarehouseSource;
use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;
use App\Domain\Integrations\Models\ErpConnection;
use App\Domain\Locations\Enums\LocationType;
use App\Domain\Locations\Models\Location;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Takes all master data of the ERP into DMS: warehouses, sites, customers with their addresses, employees. The ERP is
 * only read. Each list and each row stands on its own, so one that fails does not stop the rest. The last result is kept
 * in the cache for the screen: counts and department names, no personal data.
 */
class ErpMasterSync
{
    private const STATE = 'erp:master-sync:last';

    private const LOCK = 'erp:master-sync';

    private const SITE_NAMES = 'erp:site-names';

    private const MAX_SECONDS = 900;

    private const UNKNOWN = 'Belum diisi';

    /** What a row turned out to be, as counted. */
    private const COUNTED = ['new' => 'created', 'match' => 'linked', 'updated' => 'updated', 'linked' => 'unchanged', 'inactive' => 'inactive'];

    public function __construct(
        private readonly ErpAdapterResolver $adapters,
        private readonly ErpWarehouseImport $warehouses,
        private readonly ErpCustomerImport $customers,
        private readonly ErpEmployeeImport $employees,
    ) {}

    /** @return array<string, mixed>|null */
    public function last(): ?array
    {
        $state = Cache::get(self::STATE);
        if (is_array($state) && in_array($state['status'], ['queued', 'running'], true) && now()->diffInSeconds($state['startedAt'], true) > self::MAX_SECONDS) {
            return ['status' => 'failed', 'finishedAt' => null] + $state; // the worker died
        }

        return $state;
    }

    public function isActive(): bool
    {
        return in_array($this->last()['status'] ?? null, ['queued', 'running'], true);
    }

    public function mark(string $status): void
    {
        Cache::forever(self::STATE, ['status' => $status, 'startedAt' => now()->toIso8601String(), 'finishedAt' => null, 'sections' => [], 'newDepartments' => [], 'employeePhones' => null, 'newCrew' => 0]);
    }

    /** Null: another one is running. */
    public function run(?User $actor): ?array
    {
        $lock = Cache::lock(self::LOCK, self::MAX_SECONDS + 60);
        if (! $lock->get()) {
            return null;
        }
        try {
            $this->mark('running');
            $seen = ['newDepartments' => [], 'employeePhones' => null, 'newCrew' => 0];
            $sections = [
                'warehouses' => $this->section(fn () => $this->source(ErpWarehouseSource::class)->warehouses(), fn (ErpWarehouse $w) => $this->warehouses->link($w, $actor, true)),
                'sites' => $this->section(fn () => $this->sites(), fn (ErpWarehouse $s) => $this->site($s, $actor)),
                'customers' => $this->section(fn () => $this->customers->preview()->pluck('place')->all(), function (array $place) use ($actor): string {
                    $status = $this->customers->link($place, $actor, true);

                    return $status !== 'inactive' && $this->customers->fillBlanks($place) && $status === 'linked' ? 'updated' : $status;
                }),
                'employees' => $this->employeeSection($actor, $seen),
                'requesters' => $this->section(fn () => $this->orderAuthors(), fn (array $order) => $this->nameRequester(...$order)),
            ];
            $failed = array_filter($sections, fn (array $s) => $s['error'] !== null);
            $state = ['status' => match (true) {
                count($failed) === count($sections) => 'failed',
                $failed !== [] || array_sum(array_column($sections, 'failed')) > 0 => 'partial',
                default => 'succeeded',
            }, 'finishedAt' => now()->toIso8601String(), 'sections' => $sections] + $seen + (array) Cache::get(self::STATE);
            Cache::forever(self::STATE, $state);
            AuditLogger::record('erp.master_synced', ErpConnection::query()->where('system', (string) config('erp.system'))->first(), null, ['status' => $state['status'], 'sections' => $sections], $actor?->id);

            return $state;
        } finally {
            $lock->release();
        }
    }

    /**
     * @param  Closure(): array<mixed>  $read
     * @param  Closure(mixed): string  $take
     * @return array<string, int|string|null>
     */
    private function section(Closure $read, Closure $take): array
    {
        $counts = ['created' => 0, 'linked' => 0, 'updated' => 0, 'unchanged' => 0, 'inactive' => 0, 'failed' => 0, 'error' => null];
        try {
            $rows = $read();
        } catch (ErpAdapterException $e) {
            return ['error' => trim($e->reason.' '.$e->detail)] + $counts;
        }
        foreach ($rows as $row) {
            try {
                $counts[self::COUNTED[DB::transaction(fn () => $take($row))]]++;
            } catch (Throwable $e) {
                Log::warning('ERP master row not taken', ['row' => get_debug_type($row), 'exception' => $e::class]); // class only: no personal data
                $counts['failed']++;
            }
        }

        return $counts;
    }

    /** @return list<array{string, string}> number and author of the orders whose request still says "ERP" as its requester */
    private function orderAuthors(): array
    {
        $open = DistributionRequest::query()->where('source', 'erp')->where('erp_doc_type', 'SO')->where('requester_name', (string) config('erp.requester_name', 'ERP'))->pluck('erp_doc_no');
        if ($open->isEmpty()) {
            return [];
        }

        return collect($this->source(ErpOrderAuthorSource::class)->orderAuthors())
            ->map(fn (string $author, string $number) => [ErpDocument::normaliseDocNo($number), $author])
            ->filter(fn (array $order) => $open->contains($order[0]))->values()->all();
    }

    /** Past the model on purpose: a name is no edit of the request, so nobody's open form goes stale. */
    private function nameRequester(string $number, string $author): string
    {
        DB::table('distribution_requests')->where('source', 'erp')->where('erp_doc_type', 'SO')->where('erp_doc_no', $number)
            ->where('requester_name', (string) config('erp.requester_name', 'ERP'))->update(['requester_name' => $author]);

        return 'updated';
    }

    /** @param  array{newDepartments: list<string>, employeePhones: ?int, newCrew: int}  $seen  receives what the screen tells beside the counts */
    private function employeeSection(?User $actor, array &$seen): array
    {
        $departments = collect();
        $names = [];

        $crew = CrewMember::query()->count();

        $counts = $this->section(function () use (&$names, &$seen, &$departments, $actor): array {
            $rows = $this->source(ErpOrganizationSource::class)->employees();
            $names = array_count_values(array_map(fn (ErpEmployee $e) => ErpEmployeeImport::key($e->name), $rows));
            $seen['newDepartments'] = $this->employees->addDepartments($rows, $actor);
            $seen['employeePhones'] = count(array_filter($rows, fn (ErpEmployee $e) => $e->isActive && $e->phone !== null));
            $departments = $this->employees->departments();

            return $rows;
        }, function (ErpEmployee $e) use (&$names, &$departments, $actor): string {
            return $this->employees->link($e, $actor, $departments, $names[ErpEmployeeImport::key($e->name)] === 1);
        });
        $seen['newCrew'] = CrewMember::query()->count() - $crew;

        return $counts;
    }

    /** @return list<ErpWarehouse> */
    private function sites(): array
    {
        $sites = $this->source(ErpOrganizationSource::class)->sites();
        Cache::memo()->forever(self::SITE_NAMES, array_column(array_map(fn (ErpWarehouse $s) => ['code' => $s->code, 'name' => $s->name], $sites), 'name', 'code'));

        return $sites;
    }

    /** Name of an ERP site as of the last pull; the code itself when it is not known. */
    public static function siteName(?string $code): ?string
    {
        return $code === null ? null : ((array) Cache::memo()->get(self::SITE_NAMES, []))[$code] ?? $code;
    }

    /** A site becomes a location of its own, unless DMS has a place of that name already (often the warehouse). */
    private function site(ErpWarehouse $site, ?User $actor): string
    {
        $key = mb_substr('SITE:'.$site->code, 0, 60);
        $isKnown = Location::query()->where('erp_partner_code', $key)->exists()
            || Location::query()->whereIn('type', [LocationType::Warehouse->value, LocationType::Other->value])->pluck('name')->contains(fn (string $name) => ErpEmployeeImport::key($name) === ErpEmployeeImport::key($site->name));
        if ($isKnown) {
            return 'linked';
        }
        if (! $site->isActive) {
            return 'inactive';
        }
        $location = (new Location([
            'code' => FreeCode::for(Location::class, $site->code, 'SITE'), 'name' => $site->name, 'type' => LocationType::Other->value,
            'address' => $site->address ?? self::UNKNOWN, 'city' => self::UNKNOWN, 'region' => self::UNKNOWN, 'is_active' => true,
        ]))->forceFill(['source' => 'master', 'created_by' => $actor?->id, 'updated_by' => $actor?->id, 'erp_partner_code' => $key]);
        $location->save();
        AuditLogger::record('erp.site_linked', $location, null, ['code' => $location->code, 'erp_partner_code' => $key], $actor?->id);

        return 'new';
    }

    /**
     * @template T of object
     *
     * @param  class-string<T>  $type
     * @return T
     *
     * @throws ErpAdapterException
     */
    private function source(string $type): object
    {
        $adapter = $this->adapters->make((string) config('erp.system'));

        return $adapter instanceof $type ? $adapter : throw ErpAdapterException::because(ErpAdapterException::UNREACHABLE);
    }
}
