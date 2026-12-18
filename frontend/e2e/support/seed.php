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
use App\Domain\Identity\Models\Department;
use App\Domain\Identity\Models\Role;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

$spec = json_decode((string) getenv('E2E_SPEC'), true) ?: [];
$out = ['vehicles' => [], 'crew' => [], 'requests' => [], 'users' => []];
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

file_put_contents((string) getenv('E2E_OUT'), json_encode($out));
