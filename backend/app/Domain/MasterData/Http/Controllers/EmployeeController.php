<?php

namespace App\Domain\MasterData\Http\Controllers;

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
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $query = Employee::query()->with('department:id,name')
            ->when(isset($filters['active']), fn ($q) => $q->where('is_active', $filters['active'] === '1'))
            ->when(isset($filters['department']), fn ($q) => $q->where('department_id', $filters['department']))
            ->orderBy('name')
            ->orderBy('id');
        $this->records->search($query, $filters['q'] ?? null, ['employee_no', 'name', 'position']);

        return EmployeeResource::collection($query->cursorPaginate($filters['limit'] ?? 25)->withQueryString());
    }

    public function show(Employee $employee): EmployeeResource
    {
        $this->authorize('view', $employee);

        return new EmployeeResource($employee->load('department'));
    }

    public function store(EmployeeRequest $request): JsonResponse
    {
        $employee = $this->records->create(Employee::class, 'employee', $request->validated(), $request->user());

        return (new EmployeeResource($employee->load('department')))->response()->setStatusCode(201);
    }

    public function update(EmployeeRequest $request, Employee $employee): EmployeeResource
    {
        return new EmployeeResource($this->records->update($employee, 'employee', $request->validated(), $request->user())->load('department'));
    }
}
