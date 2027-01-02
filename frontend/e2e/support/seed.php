<?php

/**
 * E2E test data (T-016, T-036). Run through `php artisan tinker --execute="require '<this file>';"` with
 * E2E_SPEC (JSON) and E2E_OUT (path of the JSON file that receives the ids). Never used by the app.
 *
 * spec: { users: [{username, name, role | roles[]}],
 *         vehicles: [{key, type?, capacity_weight_kg?, capacity_volume_m3?, capacity_deck_area_m2?, eligible_cargo?, status?, kir_expires_on?}],
 *         crew: [{key, role?, license_class?, license_expires_on?, leave_on?}],
 *         requests: [{key, qty?, cargo_class?, weight_kg?, volume_m3?, area_m2?, status?, needed_by?, location?, entered_by?}] }
 * Requests are entered by the Admin Distribusi `distadmin` (CR-0001: no department login) unless `entered_by` names
 * another username; a `submitted` request has not been validated yet.
 */

use App\Domain\Fleet\Models\CrewLeave;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Identity\Auth\TokenIssuer;
use App\Domain\Identity\Models\Department;
use App\Domain\Identity\Models\Role;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;
use App\Domain\Planning\Models\TripStop;
use App\Domain\Planning\Models\TripJob;
use App\Domain\Planning\Models\Shipment;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

$spec = json_decode((string) getenv('E2E_SPEC'), true) ?: [];
$out = ['vehicles' => [], 'crew' => [], 'requests' => [], 'users' => [], 'fieldTrips' => []];
$tag = strtoupper(substr(md5(uniqid('', true)), 0, 5));

foreach ($spec['users'] ?? [] as $u) {
    $user = User::where('username', $u['username'])->first() ?? new User;
    $user->forceFill([
        'username' => $u['username'],
        'name' => $u['name'],
        'password' => Hash::make('password'),
        'department_id' => Department::where('code', 'DISTRIBUTION')->value('id'),
        'is_active' => true,
        'must_change_password' => false,
    ])->save();
    $user->roles()->sync(Role::whereIn('code', $u['roles'] ?? [$u['role']])->pluck('id'));
    $out['users'][$u['username']] = $user->id;
}

foreach ($spec['vehicles'] ?? [] as $i => $v) {
    $vehicle = Vehicle::factory()->create(array_filter([
        'plate_no' => "E2E {$tag} ".($i + 1),
        'type' => $v['type'] ?? 'box_truck',
        'capacity_weight_kg' => $v['capacity_weight_kg'] ?? 2000,
        'capacity_volume_m3' => $v['capacity_volume_m3'] ?? 12,
        'capacity_deck_area_m2' => $v['capacity_deck_area_m2'] ?? 20,
        'eligible_cargo' => $v['eligible_cargo'] ?? ['general'],
        'status' => $v['status'] ?? 'available',
        'kir_expires_on' => $v['kir_expires_on'] ?? null,
    ], fn ($x) => $x !== null));
    $out['vehicles'][$v['key']] = ['id' => $vehicle->id, 'plateNo' => $vehicle->plate_no];
}

foreach ($spec['crew'] ?? [] as $i => $c) {
    $member = CrewMember::factory()->create(array_filter([
        'name' => "E2E Driver {$tag}-".($i + 1),
        'role' => $c['role'] ?? 'driver',
        'license_class' => ($c['role'] ?? 'driver') === 'driver' ? ($c['license_class'] ?? 'B2') : null,
        'license_expires_on' => $c['license_expires_on'] ?? null,
    ], fn ($x) => $x !== null));
    if (isset($c['leave_on'])) {
        CrewLeave::create(['crew_member_id' => $member->id, 'from_date' => $c['leave_on'], 'to_date' => $c['leave_on'], 'reason' => 'E2E leave']);
    }
    $out['crew'][$c['key']] = ['id' => $member->id, 'name' => $member->name];
}

foreach ($spec['requests'] ?? [] as $r) {
    $admin = User::where('username', $r['entered_by'] ?? 'distadmin')->first();
    $validated = ($r['status'] ?? 'validated') === 'validated';
    $request = DistributionRequest::factory()
        ->withCargo($r['qty'] ?? 100, $r['cargo_class'] ?? 'general', $r['weight_kg'] ?? 1500)
        ->create(array_filter([
            'requester_user_id' => $admin?->id,
            'entered_by' => $admin?->id,
            'status' => $r['status'] ?? 'validated',
            'needed_by' => $r['needed_by'] ?? null,
            'cargo_volume_m3' => $r['volume_m3'] ?? null,
            'cargo_area_m2' => $r['area_m2'] ?? null,
        ], fn ($x) => $x !== null) + ['validated_at' => $validated ? now() : null]);
    if (isset($r['location'])) {
        $request->locations()->where('role', 'delivery')->update(['location_name' => $r['location']]);
    }
    $out['requests'][$r['key']] = [
        'id' => $request->id,
        'code' => $request->code,
        'itemId' => $request->items()->value('id'),
        'locationIds' => $request->locations()->orderBy('seq')->pluck('id')->all(),
    ];
}

// T-087: a driver login linked to a crew member, on an active plan with a trip today (depot + one delivery stop) that
// departs in two hours (check-in is open). A second, crew-less trip keeps the plan alive when the first is cancelled.
foreach ($spec['fieldTrips'] ?? [] as $f) {
    $user = User::where('username', $f['driver'])->first() ?? new User;
    $user->forceFill([
        'username' => $f['driver'], 'name' => 'Sopir '.$f['driver'], 'password' => Hash::make('password'),
        'department_id' => Department::where('code', 'DISTRIBUTION')->value('id'), 'is_active' => true, 'must_change_password' => $f['mustChangePassword'] ?? false,
    ])->save();
    $user->roles()->sync(Role::whereIn('code', [Role::DRIVER])->pluck('id'));
    $crew = CrewMember::where('user_id', $user->id)->first() ?? CrewMember::factory()->create([
        'name' => 'Sopir '.$f['driver'], 'role' => 'driver', 'user_id' => $user->id, 'is_active' => true,
        'license_class' => 'B2', 'license_expires_on' => now()->addYear()->toDateString(),
    ]);
    $plan = DistributionPlan::factory()->active()->create();
    $make = fn (array $attributes) => Trip::factory()->create($attributes + [
        'plan_id' => $plan->id, 'vehicle_id' => Vehicle::factory()->create(['plate_no' => "E2E {$tag} F".random_int(100, 999)])->id,
        'status' => 'assigned', 'trip_date' => now()->toDateString(), 'scheduled_depart_at' => now()->addHours(2),
    ]);
    $trip = $make(['driver_id' => $user->id]);
    TripCrew::create(['trip_id' => $trip->id, 'crew_member_id' => $crew->id, 'role' => 'driver']);
    $depot = TripStop::create(['trip_id' => $trip->id, 'seq' => 1, 'role' => 'depot', 'label' => 'Gudang E2E']);
    $stop = TripStop::create(['trip_id' => $trip->id, 'seq' => 2, 'role' => 'delivery', 'label' => 'Toko E2E']);
    $make(['driver_id' => null]);
    if (isset($f['qty'])) { // the trip carries a planned request with one line
        $request = DistributionRequest::factory()->create(['status' => 'planned', 'cargo_weight_kg' => 100, 'cargo_volume_m3' => 2, 'cargo_area_m2' => 4]);
        $request->items()->delete();
        $request->locations()->delete();
        $item = $request->items()->create(['line_no' => 1, 'description' => 'Kardus E2E', 'qty' => $f['qty'], 'uom' => 'koli', 'weight_kg' => 100, 'cargo_class' => 'general']);
        $stop->update(['request_location_id' => $request->locations()->create(['seq' => 1, 'role' => 'delivery', 'location_name' => 'Toko E2E'])->id]);
        $shipment = Shipment::create(['code' => "E2E-{$tag}", 'plan_id' => $plan->id, 'distribution_request_id' => $request->id, 'seq' => 1, 'planned_qty' => [['request_item_id' => $item->id, 'qty' => $f['qty']]], 'status' => 'pending']);
        TripJob::create(['trip_id' => $trip->id, 'shipment_id' => $shipment->id, 'distribution_request_id' => $request->id, 'seq' => 1]);
    }
    $out['fieldTrips'][$f['key']] = [
        'tripId' => $trip->id, 'tripCode' => $trip->code, 'planId' => $plan->id, 'planVersion' => $plan->version,
        'depotStopId' => $depot->id, 'stopId' => $stop->id, 'userId' => $user->id,
        'requestId' => isset($f['qty']) ? $request->id : null, 'itemId' => isset($f['qty']) ? $item->id : null,
    ];
}

// T-087: office tokens issued directly, so a suite that tests the login lockout spends none of the login budget.
foreach ($spec['tokens'] ?? [] as $username) {
    $out['tokens'][$username] = TokenIssuer::issueWeb(User::where('username', $username)->firstOrFail(), 'e2e')->plainTextToken;
}

file_put_contents((string) getenv('E2E_OUT'), json_encode($out));
