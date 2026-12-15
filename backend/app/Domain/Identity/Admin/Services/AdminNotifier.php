<?php

namespace App\Domain\Identity\Admin\Services;

use App\Domain\Identity\Admin\Notifications\AdminChangeNotification;
use App\Domain\Identity\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

/** SOD-17: notifies every active Manager and Super Admin (SECURITY-PLAN 4.5, T-63). */
class AdminNotifier
{
    /** @param array<string, mixed> $data */
    public function notifyOversight(string $event, array $data): int
    {
        $recipients = User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->whereIn('code', [Role::SUPER_ADMIN, Role::MANAGER])->whereNull('roles.retired_at'))
            ->orderBy('id')
            ->get();

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new AdminChangeNotification($event, $data));
        }

        return $recipients->count();
    }
}
