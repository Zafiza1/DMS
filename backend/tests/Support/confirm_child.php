<?php

use App\Domain\Identity\Admin\Exceptions\AdminProblem;
use App\Domain\Identity\Admin\Services\RoleChangeService;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;

// Child process of RoleAdminPgTest: confirms (default), rejects or cancels one change as one user, prints the outcome.
// usage: php confirm_child.php <actorId> <changeId> [confirm|reject|cancel]
require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

try {
    $actor = User::findOrFail($argv[1]);
    $service = $app->make(RoleChangeService::class);
    $change = match ($argv[3] ?? 'confirm') {
        'reject' => $service->reject($actor, $argv[2]),
        'cancel' => $service->cancel($actor, $argv[2]),
        default => $service->confirm($actor, $argv[2]),
    };
    echo 'OK '.$change->status;
} catch (AdminProblem $e) {
    echo 'PROBLEM '.$e->errorCode;
} catch (Throwable $e) {
    echo 'ERROR '.get_class($e).': '.$e->getMessage();
}
