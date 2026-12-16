<?php

namespace App\Domain\Fleet\Crew\Http\Controllers;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Fleet\Crew\Http\Requests\CrewMemberRequest;
use App\Domain\Fleet\Crew\Http\Resources\CrewMemberDetailResource;
use App\Domain\Fleet\Crew\Http\Resources\CrewMemberResource;
use App\Domain\Fleet\Enums\CrewRole;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Vehicles\Support\DocumentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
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

        $today = now()->startOfDay();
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
    private function readiness(Builder $query, string $readiness, Carbon $today): void
    {
        $ready = fn (Builder $q) => $q->where('is_active', true)
            ->whereNotExists(fn ($l) => $l->selectRaw('1')->from('crew_leaves')
                ->whereColumn('crew_leaves.crew_member_id', 'crew_members.id')
                ->whereDate('from_date', '<=', $today->toDateString())->whereDate('to_date', '>=', $today->toDateString()))
            ->where(fn ($w) => $w->where('role', '!=', CrewRole::Driver->value)
                ->orWhereNull('license_expires_on')->orWhereDate('license_expires_on', '>=', $today->toDateString()));

        $readiness === 'ready' ? $ready($query) : $query->whereNot(fn ($q) => $ready($q));
    }

    public function store(CrewMemberRequest $request): JsonResponse
    {
        $crew = DB::transaction(function () use ($request) {
            $crew = CrewMember::create($request->validated());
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
            $crewMember->update($data);
            AuditLogger::record('crew.updated', $crewMember, $before, $this->audited(collect($data)->only($tracked)->all()) + $this->piiMarker($data));
        });

        return new CrewMemberDetailResource($crewMember->fresh());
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
