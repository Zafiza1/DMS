<?php

namespace App\Domain\Fleet\Crew\Http\Controllers;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Fleet\Crew\Http\Requests\CrewMemberRequest;
use App\Domain\Fleet\Crew\Http\Resources\CrewMemberDetailResource;
use App\Domain\Fleet\Crew\Http\Resources\CrewMemberResource;
use App\Domain\Fleet\Crew\Services\CrewEmployeeLink;
use App\Domain\Fleet\Enums\CrewRole;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Vehicles\Services\VehicleExpiryService;
use App\Domain\Fleet\Vehicles\Support\DocumentStatus;
use App\Domain\Identity\Models\Role;
use App\Domain\MasterData\Models\Employee;
use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Enums\TripStatus;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Services\TripLogins;
use App\Models\User;
use App\Support\BusinessDay;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Driver/helper crew master data (FR-021; API-SPEC §5.4). No delete: crew are deactivated.
 * KTP and SIM numbers are never in a list; the detail shows them masked to `fleet:pii-view` holders;
 * the audited unmask is `CrewPiiController`. Audit payloads never carry phone, licence or ID numbers.
 */
class CrewMemberController extends Controller
{
    use AuthorizesRequests;

    /** Non-PII fields kept in audit before/after. */
    private const AUDITED = ['name', 'role', 'is_active', 'user_id', 'license_class', 'license_expires_on'];

    /** Fields whose change is audited by name only. */
    private const PII = ['phone', 'license_no', 'id_number'];

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', CrewMember::class);

        $filters = $request->validate([
            'role' => ['nullable', Rule::enum(CrewRole::class)],
            'active' => ['nullable', 'boolean'],
            'licenseStatus' => ['nullable', Rule::in(['expiring', 'expired'])],
            'readiness' => ['nullable', Rule::in(['ready', 'not_ready'])],
            'q' => ['nullable', 'string', 'max:100'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $today = BusinessDay::today();
        $crew = CrewMember::query()
            ->when(isset($filters['role']), fn ($q) => $q->where('role', $filters['role']))
            ->when(isset($filters['active']), fn ($q) => $q->where('is_active', $request->boolean('active')))
            ->when(($filters['licenseStatus'] ?? null) === 'expired', fn ($q) => $q->whereDate('license_expires_on', '<', $today))
            ->when(($filters['licenseStatus'] ?? null) === 'expiring', fn ($q) => $q
                ->whereDate('license_expires_on', '>=', $today)
                ->whereDate('license_expires_on', '<=', $today->copy()->addDays(DocumentStatus::windowDays())))
            ->when(isset($filters['readiness']), fn ($q) => $this->readiness($q, $filters['readiness'], $today))
            ->when(filled($filters['q'] ?? null), fn ($q) => $q->whereRaw('lower(name) like ?', ['%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($filters['q'])).'%'])) // name only: PII is not searchable (SP 6.3)
            ->orderBy('name')
            ->orderBy('id')
            ->cursorPaginate($filters['limit'] ?? 50);

        return CrewMemberResource::collection($crew);
    }

    /**
     * Readiness today (FR-025): `ready` = active, not on leave today and, for a driver, SIM not expired (a driver
     * without a recorded expiry is not tracked, as in the planning engine); `not_ready` is the complement.
     */
    private function readiness(Builder $query, string $readiness, CarbonInterface $today): void
    {
        $ready = fn (Builder $q) => $q->where('is_active', true)
            ->whereNotExists(fn ($l) => $l->selectRaw('1')->from('crew_leaves')
                ->whereColumn('crew_leaves.crew_member_id', 'crew_members.id')
                ->whereDate('from_date', '<=', $today->toDateString())->whereDate('to_date', '>=', $today->toDateString()))
            ->where(fn ($w) => $w->where('role', '!=', CrewRole::Driver->value)
                ->orWhereNull('license_expires_on')->orWhereDate('license_expires_on', '>=', $today->toDateString()));

        $readiness === 'ready' ? $ready($query) : $query->whereNot(fn ($q) => $ready($q));
    }

    /**
     * Logins a crew record may be linked to (field app access): active users holding the driver or helper role
     * that no other crew record uses. `crewMember` keeps that record's own current link in the list.
     */
    public function loginCandidates(Request $request): JsonResponse
    {
        $this->authorize('create', CrewMember::class);

        $filters = $request->validate([
            'role' => ['nullable', Rule::in(Role::FIELD)],
            'crewMember' => ['nullable', 'uuid'],
        ]);
        $roles = isset($filters['role']) ? [$filters['role']] : Role::FIELD;

        $users = User::query()
            ->with('roles')
            ->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->whereIn('code', $roles))
            ->whereNotIn('id', CrewMember::query()->whereNotNull('user_id')
                ->when(isset($filters['crewMember']), fn ($q) => $q->whereKeyNot($filters['crewMember']))
                ->select('user_id'))
            ->orderBy('name')
            ->limit(200)
            ->get()
            ->filter(fn (User $u) => $u->hasAnyRole($roles))
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'username' => $u->username,
                'role' => $u->hasRole(Role::DRIVER) ? Role::DRIVER : Role::HELPER,
            ])
            ->values();

        return response()->json(['data' => $users]);
    }

    public function store(CrewMemberRequest $request, CrewEmployeeLink $link): JsonResponse
    {
        $crew = DB::transaction(function () use ($request, $link) {
            $data = $request->validated();
            if (isset($data['employee_id'])) {
                $data['name'] = Employee::query()->findOrFail($data['employee_id'])->name;
            }
            $crew = CrewMember::create($data);
            $crew->refresh();
            $link->ensure($crew, $request->user()?->id);
            AuditLogger::record('crew.created', $crew, null, $this->audited($crew->only(self::AUDITED)) + $this->piiMarker($request->validated()));

            return $crew;
        });

        return (new CrewMemberDetailResource($crew->fresh()))->response()->setStatusCode(201);
    }

    public function show(CrewMember $crewMember): CrewMemberDetailResource
    {
        $this->authorize('view', $crewMember);

        return new CrewMemberDetailResource($crewMember);
    }

    public function update(CrewMemberRequest $request, CrewMember $crewMember): CrewMemberDetailResource
    {
        DB::transaction(function () use ($request, $crewMember) {
            $data = $request->validated();
            $tracked = array_values(array_intersect(array_keys($data), self::AUDITED));
            $before = $this->audited($crewMember->only($tracked));
            $oldExpiry = $crewMember->license_expires_on?->toDateString();
            $crewMember->update($data);
            if ($crewMember->wasChanged('name')) {
                $crewMember->employee?->update(['name' => $crewMember->name]);
            }
            if ($crewMember->wasChanged('user_id')) {
                TripLogins::follow($crewMember);
            }
            $expiryChanged = array_key_exists('license_expires_on', $data) && $oldExpiry !== $crewMember->fresh()->license_expires_on?->toDateString();
            // T-084 AL-05 (review T084-03): a SIM expiry edit close to one of the crew member's trips is a security signal.
            $nearTrip = $expiryChanged ? ['near_trip' => $this->hasTripWithin($crewMember)] : [];
            AuditLogger::record('crew.updated', $crewMember, $before, $this->audited(collect($data)->only($tracked)->all()) + $this->piiMarker($data) + $nearTrip);
        });

        return new CrewMemberDetailResource($crewMember->fresh());
    }

    /** A live trip in the next 7 days with this crew member on it (trip_crew, or as the trip's driver login). */
    private function hasTripWithin(CrewMember $crew): bool
    {
        return Trip::query()
            ->where(fn ($q) => $q->whereIn('id', DB::table('trip_crew')->where('crew_member_id', $crew->id)->select('trip_id'))
                ->when($crew->user_id !== null, fn ($q) => $q->orWhere('driver_id', $crew->user_id)))
            ->whereDate('trip_date', '>=', BusinessDay::today()->toDateString())
            ->whereDate('trip_date', '<=', BusinessDay::today()->addDays(VehicleExpiryService::NEAR_TRIP_DAYS)->toDateString())
            ->whereNotIn('status', [TripStatus::Cancelled->value, TripStatus::Closed->value])
            ->whereHas('plan', fn ($q) => $q->whereIn('status', [PlanStatus::Draft->value, PlanStatus::PendingApproval->value, PlanStatus::Active->value]))
            ->exists();
    }

    /** Names of PII fields in the write, never their values. @param array<string, mixed> $data @return array{pii_changed: bool, pii_fields: list<string>} */
    private function piiMarker(array $data): array
    {
        $fields = array_values(array_intersect(self::PII, array_keys($data)));

        return ['pii_changed' => $fields !== [], 'pii_fields' => $fields];
    }

    /** @param array<string, mixed> $values @return array<string, mixed> */
    private function audited(array $values): array
    {
        return array_map(fn ($v) => $v instanceof \DateTimeInterface ? $v->format('Y-m-d') : ($v instanceof \BackedEnum ? $v->value : $v), $values);
    }
}
