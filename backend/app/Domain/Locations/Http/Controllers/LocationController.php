<?php

namespace App\Domain\Locations\Http\Controllers;

use App\Domain\Locations\Enums\LocationType;
use App\Domain\Locations\Http\Requests\StoreLocationRequest;
use App\Domain\Locations\Http\Requests\UpdateLocationRequest;
use App\Domain\Locations\Http\Resources\LocationResource;
use App\Domain\Locations\Models\Location;
use App\Domain\Locations\Services\LocationKey;
use App\Domain\Locations\Services\LocationService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Location master data (CR-05, FR-008; API-SPEC 5.4a). No delete route exists: locations are deactivated. */
class LocationController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly LocationService $locations) {}

    /** List and typeahead for stop pickers: `q` over code, name, address, city; cursor paginated. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Location::class);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', Rule::enum(LocationType::class)],
            'region' => ['nullable', 'string', 'max:80'],
            'city' => ['nullable', 'string', 'max:80'],
            'active' => ['nullable', 'in:0,1'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $term = LocationKey::normalise($filters['q'] ?? '');
        $query = Location::query()
            ->when($term !== '', function ($q) use ($term) {
                // Case-insensitive on both engines; `!` escapes the LIKE wildcards so "100%" is a literal search.
                $like = '%'.strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
                $q->where(function ($w) use ($like) {
                    foreach (['code', 'name', 'address', 'city'] as $column) {
                        $w->orWhereRaw("lower({$column}) like ? escape '!'", [$like]);
                    }
                });
            })
            ->when(isset($filters['type']), fn ($q) => $q->where('type', $filters['type']))
            ->when(isset($filters['region']), fn ($q) => $q->whereRaw('lower(region) = ?', [LocationKey::normalise($filters['region'])]))
            ->when(isset($filters['city']), fn ($q) => $q->whereRaw('lower(city) = ?', [LocationKey::normalise($filters['city'])]))
            ->when(isset($filters['active']), fn ($q) => $q->where('is_active', $filters['active'] === '1'))
            ->orderBy('name')
            ->orderBy('id');

        return LocationResource::collection($query->cursorPaginate($filters['limit'] ?? 25)->withQueryString());
    }

    public function show(Location $location): LocationResource
    {
        $this->authorize('view', $location);
        $location->used_by_requests = DB::table('request_locations')
            ->where('location_id', $location->id)
            ->distinct()
            ->count('distribution_request_id');

        return new LocationResource($location);
    }

    public function store(StoreLocationRequest $request): JsonResponse
    {
        $location = $this->locations->createMaster($request->validated(), $request->user(), $request->confirmsDuplicate());

        return (new LocationResource($location))->response()->setStatusCode(201);
    }

    public function update(UpdateLocationRequest $request, Location $location): LocationResource
    {
        return new LocationResource($this->locations->update($location, $request->validated(), $request->user(), $request->confirmsDuplicate()));
    }
}
