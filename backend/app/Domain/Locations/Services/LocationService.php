<?php

namespace App\Domain\Locations\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Locations\Enums\LocationSource;
use App\Domain\Locations\Exceptions\LocationProblem;
use App\Domain\Locations\Models\Location;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Shared\Services\CodeSequence;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Creating, editing and deactivating master locations (CR-05, FR-008; API-SPEC 5.4a).
 *
 * Trust columns (`source`, `created_by`, `updated_by`, `created_via_request_id`, `migration_key`, and
 * `is_active` on create) are set here from the actor and the route, never from request input.
 * Generated codes use their own sequences (`LOC-R` request form), never `LOC-M` (reserved for migration 013, T-041 F8).
 */
class LocationService
{
    /** Code prefixes owned by a sequence; a person may not type one (see StoreLocationRequest). */
    public const RESERVED_PREFIXES = ['LOC-M-', 'LOC-R-', 'LOC-T-'];

    /** Largest list of "possible duplicate" matches returned to the client. */
    private const DUPLICATE_LIMIT = 10;

    /** Columns audited as before/after: contact PII is only flagged, never copied into the log. */
    private const AUDITED = ['code', 'name', 'type', 'address', 'city', 'region', 'latitude', 'longitude', 'time_window_start', 'time_window_end', 'erp_partner_code', 'company'];

    public function __construct(private readonly CodeSequence $codes) {}

    /**
     * Master data entry by Supervisor or Super Admin (`source = master`).
     *
     * @param  array<string, mixed>  $data  validated input; `code` required
     */
    public function createMaster(array $data, User $actor, bool $confirmDuplicate): Location
    {
        return $this->create($data, $actor, LocationSource::Master, null, $confirmDuplicate);
    }

    /**
     * Entry from the request form (`source = request_form`, active, linked to the request); the code is generated.
     *
     * @param  array<string, mixed>  $data  validated input; any `code` is ignored
     */
    public function createFromRequest(array $data, User $actor, DistributionRequest $request, bool $confirmDuplicate): Location
    {
        unset($data['code']);

        return $this->create($data, $actor, LocationSource::RequestForm, $request, $confirmDuplicate);
    }

    /** @param  array<string, mixed>  $data */
    private function create(array $data, User $actor, LocationSource $source, ?DistributionRequest $request, bool $confirmDuplicate): Location
    {
        $data = $this->tidy($data);
        if (! $confirmDuplicate) {
            $matches = $this->duplicates($data['name'], $data['address']);
            if ($matches !== []) {
                throw LocationProblem::possibleDuplicate($matches);
            }
        }

        try {
            return DB::transaction(function () use ($data, $actor, $source, $request) {
                $code = $data['code'] ?? $this->codes->next('LOC-R');
                if (isset($data['code']) && Location::where('code', $code)->exists()) {
                    throw LocationProblem::codeTaken();
                }
                $location = new Location(array_diff_key($data, ['code' => 1, 'confirm_duplicate' => 1]));
                $location->forceFill([
                    'code' => $code,
                    'is_active' => true,
                    'source' => $source,
                    'created_via_request_id' => $request?->id,
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ])->save();

                AuditLogger::record(
                    $request === null ? 'location.created' : 'location.created_via_request',
                    $location,
                    null,
                    $this->snapshot($location) + ['source' => $source->value, 'request_id' => $request?->id],
                );

                return $location->fresh();
            });
        } catch (UniqueConstraintViolationException $e) {
            // Lost a race on `code`: the unique index is the final word. An ERP partner code clash is a field error.
            if (str_contains($e->getMessage(), 'erp_partner_code')) {
                throw LocationProblem::erpCodeTaken();
            }
            throw LocationProblem::codeTaken();
        }
    }

    /** @param  array<string, mixed>  $data  validated partial input */
    public function update(Location $location, array $data, User $actor, bool $confirmDuplicate): Location
    {
        $data = $this->tidy($data);
        $data = array_diff_key($data, ['confirm_duplicate' => 1]);

        $identityChanged = (isset($data['name']) && $data['name'] !== $location->name)
            || (isset($data['address']) && $data['address'] !== $location->address);
        if ($identityChanged && ! $confirmDuplicate) {
            $matches = $this->duplicates($data['name'] ?? $location->name, $data['address'] ?? $location->address, $location->id);
            if ($matches !== []) {
                throw LocationProblem::possibleDuplicate($matches);
            }
        }

        try {
            return DB::transaction(function () use ($location, $data, $actor) {
                $location = Location::whereKey($location->id)->lockForUpdate()->firstOrFail();
                $wasActive = $location->is_active;
                $before = $this->snapshot($location);
                $contactBefore = [$location->contact_name, $location->contact_phone];
                $notesBefore = $location->access_notes;

                $location->fill(array_diff_key($data, ['is_active' => 1]));
                if (array_key_exists('is_active', $data)) {
                    $location->is_active = (bool) $data['is_active'];
                }
                $location->forceFill(['updated_by' => $actor->id]);

                $fieldsChanged = $location->isDirty(array_keys($before + ['contact_name' => 1, 'contact_phone' => 1, 'access_notes' => 1]));
                $after = $this->snapshot($location);
                $contactChanged = $contactBefore !== [$location->contact_name, $location->contact_phone];
                $notesChanged = $notesBefore !== $location->access_notes;
                $location->save();

                if ($fieldsChanged) {
                    AuditLogger::record('location.updated', $location, $before, $after + ($contactChanged ? ['contact_changed' => true] : []) + ($notesChanged ? ['access_notes_changed' => true] : []));
                }
                if ($wasActive !== $location->is_active) {
                    AuditLogger::record($location->is_active ? 'location.reactivated' : 'location.deactivated', $location, ['is_active' => $wasActive], ['is_active' => $location->is_active]);
                }

                return $location->fresh();
            });
        } catch (UniqueConstraintViolationException) {
            throw LocationProblem::erpCodeTaken();
        }
    }

    /**
     * Locations that look like the same place (same normalised name and address, as in migration 013's key).
     *
     * @return list<array{id: string, code: string, name: string, address: string, isActive: bool}>
     */
    public function duplicates(string $name, string $address, ?string $exceptId = null): array
    {
        $normalName = LocationKey::normalise($name);
        $normalAddress = LocationKey::normalise($address);
        $key = LocationKey::for($name, $address);

        return Location::query()
            ->where(fn ($q) => $q->whereRaw('lower(name) = ?', [$normalName])->orWhere('migration_key', $key))
            ->when($exceptId !== null, fn ($q) => $q->whereKeyNot($exceptId))
            ->orderBy('code')
            ->limit(200)
            ->get(['id', 'code', 'name', 'address', 'is_active'])
            ->filter(fn (Location $l) => LocationKey::normalise($l->name) === $normalName && LocationKey::normalise($l->address) === $normalAddress)
            ->take(self::DUPLICATE_LIMIT)
            ->map(fn (Location $l) => ['id' => $l->id, 'code' => $l->code, 'name' => $l->name, 'address' => $l->address, 'isActive' => $l->is_active])
            ->values()
            ->all();
    }

    /** @return array<string, mixed> non-PII fields for the audit trail */
    private function snapshot(Location $location): array
    {
        $out = [];
        foreach (self::AUDITED as $field) {
            $value = $location->{$field};
            $out[$field] = $value instanceof \BackedEnum ? $value->value : $value;
        }

        return $out;
    }

    /** @param  array<string, mixed>  $data */
    private function tidy(array $data): array
    {
        foreach (['name', 'city', 'region'] as $field) {
            if (isset($data[$field]) && is_string($data[$field])) {
                $data[$field] = LocationKey::tidy($data[$field]);
            }
        }
        // Times arrive as H:i; store H:i:s so an unchanged value is not seen as a change.
        foreach (['time_window_start', 'time_window_end'] as $field) {
            if (isset($data[$field]) && preg_match('/^\d{2}:\d{2}$/', $data[$field]) === 1) {
                $data[$field] .= ':00';
            }
        }
        if (isset($data['address']) && is_string($data['address'])) {
            $data['address'] = trim($data['address']);
        }

        return $data;
    }
}
