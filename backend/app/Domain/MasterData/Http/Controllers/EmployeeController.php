<?php

namespace App\Domain\MasterData\Http\Controllers;

use App\Domain\Fleet\Crew\Services\CrewEmployeeLink;
use App\Domain\Identity\Models\Department;
use App\Domain\Integrations\Erp\Sync\ErpMasterSync;
use App\Domain\MasterData\Http\Requests\EmployeeRequest;
use App\Domain\MasterData\Http\Resources\EmployeeResource;
use App\Domain\MasterData\Models\Employee;
use App\Domain\MasterData\Services\MasterRecordService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;

/** Master employee. No delete route exists: a record is deactivated. */
class EmployeeController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly MasterRecordService $records) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Employee::class);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'active' => ['nullable', 'in:0,1'],
            'department' => ['nullable', 'string', 'uuid'],
            'site' => ['nullable', 'string', 'max:60'],
            'type' => ['nullable', 'in:staff,crew,driver,helper'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $query = Employee::query()->with(['department:id,name', 'crew'])
            ->when(isset($filters['active']), fn ($q) => $q->where('is_active', $filters['active'] === '1'))
            ->when(isset($filters['department']), fn ($q) => $q->where('department_id', $filters['department']))
            ->when(isset($filters['site']), fn ($q) => $q->where('site_code', $filters['site']))
            ->when(($filters['type'] ?? null) === 'staff', fn ($q) => $q->whereDoesntHave('crew'))
            ->when(($filters['type'] ?? null) === 'crew', fn ($q) => $q->whereHas('crew'))
            ->when(in_array($filters['type'] ?? null, ['driver', 'helper'], true), fn ($q) => $q->whereHas('crew', fn ($c) => $c->where('role', $filters['type'])))
            ->orderBy('name')
            ->orderBy('id');
        $this->records->search($query, $filters['q'] ?? null, ['employee_no', 'name', 'position']);

        // What the list can be filtered by: only departments and work sites somebody is in.
        $used = fn (string $column) => Employee::query()->whereNotNull($column)->distinct()->pluck($column);

        return EmployeeResource::collection($query->cursorPaginate($filters['limit'] ?? 25)->withQueryString())->additional(['filters' => [
            'departments' => Department::query()->whereIn('id', $used('department_id'))->orderBy('name')->get(['id', 'name']),
            'sites' => $used('site_code')->map(fn (string $code) => ['code' => $code, 'name' => ErpMasterSync::siteName($code)])->sortBy('name')->values(),
        ]]);
    }

    public function show(Employee $employee): EmployeeResource
    {
        $this->authorize('view', $employee);

        return new EmployeeResource($employee->load(['department', 'crew']));
    }

    public function store(EmployeeRequest $request, CrewEmployeeLink $link): JsonResponse
    {
        $data = $request->validated();
        $data['employee_no'] ??= $link->freeNumber();
        $employee = $this->records->create(Employee::class, 'employee', $data, $request->user());

        return (new EmployeeResource($employee->load(['department', 'crew'])))->response()->setStatusCode(201);
    }

    public function update(EmployeeRequest $request, Employee $employee): EmployeeResource
    {
        return new EmployeeResource($this->records->update($employee, 'employee', $request->validated(), $request->user())->load(['department', 'crew']));
    }
}
