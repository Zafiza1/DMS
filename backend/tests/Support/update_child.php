<?php

use App\Domain\Identity\Admin\Exceptions\AdminProblem;
use App\Domain\Identity\Admin\Services\UserAdminService;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;

// Child process of RoleAdminPgTest::test_update_locks_privileged_roles_before_the_target: renames one user as one admin.
// usage: php update_child.php <actorId> <targetId>
require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

try {
    $result = $app->make(UserAdminService::class)->update(User::findOrFail($argv[1]), User::findOrFail($argv[2]), ['name' => 'Renamed by child']);
    echo 'OK '.$result['user']->name;
} catch (AdminProblem $e) {
    echo 'PROBLEM '.$e->errorCode;
} catch (Throwable $e) {
    echo 'ERROR '.get_class($e).': '.$e->getMessage();
}
