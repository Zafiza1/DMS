<?php

namespace App\Domain\Fleet\Vehicles\Services;

use App\Domain\Fleet\Vehicles\Notifications\VehicleEventNotification;
use App\Domain\Identity\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

/** Notifies every active Manager about a fleet event. */
class VehicleNotifier
{
    /** @param array<string, mixed> $data */
    public function notifyManagers(string $event, array $data): int
    {
        $recipients = User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->where('code', Role::MANAGER)->whereNull('roles.retired_at'))
            ->orderBy('id')
            ->get();

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new VehicleEventNotification($event, $data));
        }

        return $recipients->count();
    }
}
