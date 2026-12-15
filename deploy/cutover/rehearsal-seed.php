<?php

/**
 * T-062 rehearsal seed: SYNTHETIC, production-SHAPED data in the OLD schema (before migrations 010..027).
 *
 * NOT production data. Every name and email is invented (domain synthetic.invalid). It exists only because the
 * anonymised production copy of D-S3-6 was not supplied; the runbook states go-live stays blocked until the
 * rehearsal has run on real-shaped data. Refuses to run unless DB_DATABASE ends in `_pgtest`.
 *
 *   cd backend && DB_CONNECTION=pgsql DB_DATABASE=dms_xxx_pgtest ... php ../deploy/cutover/rehearsal-seed.php [requests=3000]
 *
 * Prints one JSON line with the seeded counts (the expected values the post-run check compares against).
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require __DIR__.'/../../backend/vendor/autoload.php';
$app = require __DIR__.'/../../backend/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! str_ends_with((string) env('DB_DATABASE'), '_pgtest') || DB::getDriverName() !== 'pgsql') {
    fwrite(STDERR, "Refused: the seed only runs on a PostgreSQL database whose name ends in _pgtest.\n");
    exit(1);
}
$nRequests = (int) ($argv[1] ?? 3000);
mt_srand(62);
$now = now()->toDateTimeString();
$uuid = fn () => (string) Str::uuid();

// roles (old model)
$roleIds = [];
foreach (['admin', 'manager', 'planner', 'fleet_coordinator', 'requester', 'approver', 'warehouse', 'auditor', 'driver'] as $code) {
    $roleIds[$code] = $uuid();
    DB::table('roles')->insert(['id' => $roleIds[$code], 'code' => $code, 'name' => ucfirst($code), 'created_at' => $now, 'updated_at' => $now]);
}
$dept = $uuid();
DB::table('departments')->insert(['id' => $dept, 'code' => 'SYN', 'name' => 'Synthetic department', 'created_at' => $now, 'updated_at' => $now]);
$type = $uuid();
DB::table('request_types')->insert(['id' => $type, 'code' => 'SYN', 'name' => 'Synthetic type', 'created_at' => $now, 'updated_at' => $now]);

// users: [name, role codes, active]
$spec = [
    ['Syn Admin One', ['admin'], true], ['Syn Admin Two', ['admin'], true], ['Syn Admin Stale', ['admin'], true], // third admin is NOT on the signed list
    ['Syn Manager One', ['manager'], true], ['Syn Manager Two', ['manager'], true], ['Syn Manager Three', ['manager', 'approver'], true],
    ['Syn Planner Both', ['planner', 'fleet_coordinator'], true], ['Syn Auditor', ['auditor'], true], ['Syn Leaver', ['requester'], false],
    ['Syn NoRole', [], true],
];
foreach (range(1, 6) as $i) {
    $spec[] = ["Syn Planner $i", ['planner'], true];
}
foreach (range(1, 4) as $i) {
    $spec[] = ["Syn Fleet $i", ['fleet_coordinator'], true];
}
foreach (range(1, 12) as $i) {
    $spec[] = ["Syn Driver $i", ['driver'], true];
}
foreach (range(1, 20) as $i) {
    $spec[] = ["Syn Requester $i", ['requester'], true];
}
foreach (range(1, 3) as $i) {
    $spec[] = ["Syn Warehouse $i", ['warehouse'], true];
}
$userIds = [];
$password = password_hash('synthetic-rehearsal-only', PASSWORD_BCRYPT, ['cost' => 4]);
foreach ($spec as $i => [$name, $codes, $active]) {
    $id = $uuid();
    $userIds[] = ['id' => $id, 'name' => $name, 'email' => 'syn.user'.($i + 1).'@synthetic.invalid', 'codes' => $codes];
    DB::table('users')->insert(['id' => $id, 'name' => $name, 'email' => 'syn.user'.($i + 1).'@synthetic.invalid', 'password' => $password,
        'is_active' => $active, 'department_id' => $dept, 'created_at' => $now, 'updated_at' => $now]);
    foreach ($codes as $c) {
        DB::table('user_role')->insert(['user_id' => $id, 'role_id' => $roleIds[$c]]);
    }
}
$requester = collect($userIds)->first(fn ($u) => in_array('requester', $u['codes'], true))['id'];

// tokens and sessions of old users (the cutover must delete every one)
$tokens = 0;
foreach ($userIds as $u) {
    DB::table('personal_access_tokens')->insert(['tokenable_type' => 'App\\Models\\User', 'tokenable_id' => $u['id'], 'name' => 'web',
        'token' => hash('sha256', $u['id']), 'abilities' => '["*"]', 'created_at' => $now, 'updated_at' => $now]);
    $tokens++;
}

// requests with free-text stops: 250 distinct places reused across requests, with case/space variants (dedupe by normalised name+address)
$places = [];
for ($p = 1; $p <= 250; $p++) {
    $places[] = ["Gudang Sintetis $p", "Jl. Sintetis No. $p, Kota Contoh"];
}
$statusMix = ['submitted' => 0.35, 'approved' => 0.15, 'in_review' => 0.05, 'closed' => 0.25, 'cancelled' => 0.1, 'rejected' => 0.1];
$pick = function () use ($statusMix) {
    $r = mt_rand() / mt_getrandmax();
    $acc = 0.0;
    foreach ($statusMix as $s => $w) {
        $acc += $w;
        if ($r <= $acc) {
            return $s;
        }
    }

    return 'closed';
};
$counts = ['requests' => 0, 'stops' => 0, 'submitted' => 0, 'emergency' => 0, 'urgent_no_reason' => 0];
$rows = [];
$stops = [];
for ($i = 1; $i <= $nRequests; $i++) {
    $id = $uuid();
    $status = $pick();
    $emergency = mt_rand(1, 100) <= 6;
    $urgent = ! $emergency && mt_rand(1, 100) <= 4;
    $reason = $emergency ? (mt_rand(0, 2) === 0 ? null : (mt_rand(0, 1) ? 'Pelanggan menunggu, stok habis' : 'mendesak')) : null;
    $rows[] = ['id' => $id, 'code' => sprintf('DR-SYN-%06d', $i), 'request_type_id' => $type, 'requester_user_id' => $requester, 'department_id' => $dept,
        'priority' => ($emergency || $urgent) ? 'urgent' : 'normal', 'is_emergency' => $emergency, 'status' => $status, 'emergency_reason' => $reason,
        'requested_priority' => 'normal', 'submitted_at' => $now, 'created_at' => $now, 'updated_at' => $now];
    $counts['requests']++;
    $counts['submitted'] += $status === 'submitted' ? 1 : 0;
    $counts['emergency'] += $emergency ? 1 : 0;
    $counts['urgent_no_reason'] += ($urgent && ! in_array($status, ['closed', 'cancelled', 'rejected'], true)) ? 1 : 0;
    foreach ([['pickup', 1], ['delivery', 2]] as [$role, $seq]) {
        [$n, $a] = $places[mt_rand(0, 249)];
        $variant = mt_rand(0, 3);
        $stops[] = ['id' => $uuid(), 'distribution_request_id' => $id, 'seq' => $seq, 'role' => $role,
            'location_name' => $variant === 1 ? strtoupper($n) : ($variant === 2 ? "  $n " : $n), 'address' => $variant === 3 ? str_replace(' ', '  ', $a) : $a,
            'contact_name' => 'Kontak Sintetis', 'contact_phone' => '0800000'.mt_rand(1000, 9999), 'created_at' => $now, 'updated_at' => $now];
        $counts['stops']++;
    }
}
foreach (array_chunk($rows, 300) as $c) {
    DB::table('distribution_requests')->insert($c);
}
foreach (array_chunk($stops, 300) as $c) {
    DB::table('request_locations')->insert($c);
}

// crew with plaintext PII-shaped values (022 encrypts license_no)
$crew = 0;
foreach (range(1, 15) as $i) {
    DB::table('crew_members')->insert(['id' => $uuid(), 'name' => "Syn Crew $i", 'role' => $i % 3 ? 'driver' : 'helper', 'phone' => '0800000'.(2000 + $i),
        'license_no' => 'SIM-SYN-'.str_pad((string) $i, 8, '0', STR_PAD_LEFT), 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
    $crew++;
}

echo json_encode([
    'synthetic' => true,
    'users' => count($userIds), 'tokens' => $tokens, 'crew' => $crew,
    'managers' => 3, 'admins_total' => 3, 'users_without_role_or_dropped_roles_only' => 'see sign-off report',
] + $counts, JSON_UNESCAPED_SLASHES)."\n";
