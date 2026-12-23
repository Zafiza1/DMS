<?php

namespace App\Domain\MasterData\Http\Controllers;

use App\Domain\MasterData\Http\Requests\CustomerRequest;
use App\Domain\MasterData\Http\Resources\CustomerResource;
use App\Domain\MasterData\Models\Customer;
use App\Domain\MasterData\Services\MasterRecordService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;

/** Master customer. No delete route exists: a record is deactivated. */
class CustomerController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly MasterRecordService $records) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Customer::class);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'active' => ['nullable', 'in:0,1'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $query = Customer::query()
            ->when(isset($filters['active']), fn ($q) => $q->where('is_active', $filters['active'] === '1'))
            ->orderBy('name')
            ->orderBy('id');
        $this->records->search($query, $filters['q'] ?? null, ['code', 'name', 'city', 'contact_name']);

        return CustomerResource::collection($query->cursorPaginate($filters['limit'] ?? 25)->withQueryString());
    }

    public function show(Customer $customer): CustomerResource
    {
        $this->authorize('view', $customer);

        return new CustomerResource($customer);
    }

    public function store(CustomerRequest $request): JsonResponse
    {
        $customer = $this->records->create(Customer::class, 'customer', $request->validated(), $request->user());

        return (new CustomerResource($customer))->response()->setStatusCode(201);
    }

    public function update(CustomerRequest $request, Customer $customer): CustomerResource
    {
        return new CustomerResource($this->records->update($customer, 'customer', $request->validated(), $request->user()));
    }
}
