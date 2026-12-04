<?php

namespace App\Domain\Fleet\Http\Controllers;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Fleet\Http\Requests\CrewMemberRequest;
use App\Domain\Fleet\Http\Resources\CrewMemberResource;
use App\Domain\Fleet\Models\CrewMember;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

/** Driver/helper/crew master data (FR-021; API-SPEC §5.4). No delete: crew are deactivated. */
class CrewMemberController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', CrewMember::class);

        $crew = CrewMember::query()
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->string('role')))
            ->when($request->has('active'), fn ($q) => $q->where('is_active', $request->boolean('active')))
            ->orderBy('name')
            ->orderBy('id')
            ->cursorPaginate(min((int) $request->integer('limit', 50), 100));

        return CrewMemberResource::collection($crew);
    }

    public function store(CrewMemberRequest $request): JsonResponse
    {
        $crew = DB::transaction(function () use ($request) {
            $crew = CrewMember::create($request->validated());
            // No phone/licence in the audit payload (PII minimisation, SECURITY-PLAN §6).
            AuditLogger::record('crew.created', $crew, null, $crew->only(['name', 'role', 'is_active', 'user_id']));

            return $crew;
        });

        return (new CrewMemberResource($crew->fresh()))->response()->setStatusCode(201);
    }

    public function show(CrewMember $crewMember): CrewMemberResource
    {
        $this->authorize('view', $crewMember);

        return new CrewMemberResource($crewMember);
    }

    public function update(CrewMemberRequest $request, CrewMember $crewMember): CrewMemberResource
    {
        DB::transaction(function () use ($request, $crewMember) {
            $data = $request->validated();
            $tracked = array_values(array_intersect(array_keys($data), ['name', 'role', 'is_active', 'user_id']));
            $before = $crewMember->only($tracked);
            $crewMember->update($data);
            AuditLogger::record('crew.updated', $crewMember, $before, collect($data)->only($tracked)->all() + ['pii_changed' => array_key_exists('phone', $data) || array_key_exists('license_no', $data)]);
        });

        return new CrewMemberResource($crewMember->fresh());
    }
}
