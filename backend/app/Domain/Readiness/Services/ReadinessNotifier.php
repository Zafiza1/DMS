<?php

namespace App\Domain\Readiness\Services;

use App\Domain\Fleet\Vehicles\Notifications\VehicleEventNotification;
use App\Domain\Identity\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

/** In-app notice to every active Supervisor (critical checklist failure, FR-025a). */
class ReadinessNotifier
{
    /** @param array<string, mixed> $data */
    public function notifySupervisors(string $event, array $data): int
    {
        $recipients = User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->where('code', Role::SUPERVISOR)->whereNull('roles.retired_at'))
            ->orderBy('id')
            ->get();

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new VehicleEventNotification($event, $data));
        }

        return $recipients->count();
    }
}
