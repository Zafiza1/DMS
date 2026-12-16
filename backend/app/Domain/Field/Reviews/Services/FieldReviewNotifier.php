<?php

namespace App\Domain\Field\Reviews\Services;

use App\Domain\Field\Reviews\Notifications\FieldReviewNotification;
use App\Domain\Identity\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

class FieldReviewNotifier
{
    /** @param  array<string, mixed>  $data */
    public function notifySupervisorsAndManagers(string $event, array $data): int
    {
        return $this->send([Role::SUPERVISOR, Role::MANAGER], $event, $data);
    }

    /** @param  array<string, mixed>  $data */
    public function notifyManagers(string $event, array $data): int
    {
        return $this->send([Role::MANAGER], $event, $data);
    }

    /** @param  list<string>  $roles */
    private function send(array $roles, string $event, array $data): int
    {
        $recipients = User::query()->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->whereIn('roles.code', $roles)->whereNull('roles.retired_at'))
            ->orderBy('id')->get();
        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new FieldReviewNotification($event, $data));
        }

        return $recipients->count();
    }
}
