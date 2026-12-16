<?php

namespace App\Domain\Notifications\Services;

use App\Domain\Notifications\Notifications\DomainNotification;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

/**
 * Reusable in-app notifier (T-010; T-084 alerts use `toRoles`). One notification per recipient and call: ids are
 * de-duplicated, the actor is never notified of their own action, inactive users and retired roles are skipped.
 */
class Notifier
{
    /**
     * @param  array<string, mixed>  $data
     * @param  list<string|null>  $userIds
     */
    public function toUsers(string $event, array $data, array $userIds, ?string $exceptUserId = null): int
    {
        $ids = array_values(array_unique(array_filter($userIds, fn ($id) => is_string($id) && $id !== '' && $id !== $exceptUserId)));
        if ($ids === []) {
            return 0;
        }

        return $this->send($event, $data, User::query()->where('is_active', true)->whereIn('id', $ids)->orderBy('id')->get());
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $roleCodes
     */
    public function toRoles(string $event, array $data, array $roleCodes, ?string $exceptUserId = null): int
    {
        $recipients = User::query()
            ->where('is_active', true)
            ->when($exceptUserId !== null, fn ($q) => $q->where('id', '!=', $exceptUserId))
            ->whereHas('roles', fn ($q) => $q->whereIn('code', $roleCodes)->whereNull('roles.retired_at'))
            ->orderBy('id')
            ->get();

        return $this->send($event, $data, $recipients);
    }

    private function send(string $event, array $data, $recipients): int
    {
        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new DomainNotification($event, $data));
        }

        return $recipients->count();
    }
}
