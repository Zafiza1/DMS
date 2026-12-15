<?php

/**
 * Read-only user mapping report for the sign-off of the role cutover (CR-0001 section 3b step 1, ST-70).
 *
 * Prints, per user, the roles held today, the roles the cutover will give, and whether the user ends up deactivated,
 * using the same pure function as the cutover (RoleMapping::map). Writes NOTHING. Contains names and emails: it is
 * for the Manager and Super Admin who sign, never for tickets, chat or the repository.
 *
 *   cd backend && php ../deploy/cutover/user-mapping-report.php --super-admins=a@x,b@x [--format=table|csv]
 *
 * The SHA-256 printed at the end is the hash of the list as `dms:role-cutover-signoff` will store it: sign THIS list.
 */

use App\Domain\Identity\Cutover\RoleMapping;
use App\Domain\Identity\Cutover\SignedList;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../backend/vendor/autoload.php';
$app = require __DIR__.'/../../backend/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$opts = getopt('', ['super-admins:', 'format::']);
$signed = array_values(array_unique(array_filter(array_map(fn ($e) => mb_strtolower(trim($e)), explode(',', (string) ($opts['super-admins'] ?? ''))))));
$format = $opts['format'] ?? 'table';
if ($signed === []) {
    fwrite(STDERR, "Refused: pass the proposed Super Admin list with --super-admins=email,email\n");
    exit(1);
}

$old = [];
foreach (DB::table('user_role')->join('roles', 'roles.id', '=', 'user_role.role_id')->get(['user_role.user_id', 'roles.code']) as $r) {
    $old[$r->user_id][] = $r->code;
}
$rows = [];
$summary = ['users' => 0, 'active' => 0, 'deactivate' => 0, 'multi_role' => 0, 'unknown_signed' => 0];
foreach (DB::table('users')->orderBy('email')->get(['id', 'name', 'email', 'is_active']) as $u) {
    $codes = $old[$u->id] ?? [];
    sort($codes);
    $new = $u->is_active ? RoleMapping::map($codes, in_array(mb_strtolower($u->email), $signed, true)) : $codes; // inactive users are not touched
    $deactivate = (bool) $u->is_active && $new === [];
    $summary['users']++;
    $summary['active'] += $u->is_active ? 1 : 0;
    $summary['deactivate'] += $deactivate ? 1 : 0;
    $summary['multi_role'] += count($codes) > 1 ? 1 : 0;
    $rows[] = [$u->name, $u->email, $u->is_active ? 'active' : 'inactive', implode('+', $codes) ?: '-', implode('+', $new) ?: '-', $deactivate ? 'DEACTIVATE' : ''];
}
$known = array_map(fn ($r) => mb_strtolower($r[1]), $rows);
foreach ($signed as $e) {
    if (! in_array($e, $known, true)) {
        $summary['unknown_signed']++;
        fwrite(STDERR, "WARNING: signed email not found in users: {$e}\n");
    }
}

$head = ['User', 'Email', 'State', 'Old roles', 'New roles', 'Action'];
if ($format === 'csv') {
    $out = fopen('php://output', 'w');
    fputcsv($out, $head);
    foreach ($rows as $r) {
        fputcsv($out, $r);
    }
} else {
    $w = array_map(fn ($i) => max(strlen($head[$i]), ...array_map(fn ($r) => strlen($r[$i]), $rows)), array_keys($head));
    $line = fn (array $r) => implode(' | ', array_map(fn ($c, $i) => str_pad($c, $w[$i]), $r, array_keys($r)));
    echo $line($head)."\n".str_repeat('-', array_sum($w) + 3 * (count($w) - 1))."\n";
    foreach ($rows as $r) {
        echo $line($r)."\n";
    }
}
fwrite(STDERR, sprintf("\nUsers %d (active %d); will be DEACTIVATED %d; held more than one role %d.\nSigned Super Admin list (%d): SHA-256 %s\n",
    $summary['users'], $summary['active'], $summary['deactivate'], $summary['multi_role'], count($signed), SignedList::hash($signed)));
exit($summary['unknown_signed'] > 0 ? 2 : 0);
