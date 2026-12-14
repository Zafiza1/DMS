<?php

namespace App\Domain\Identity\Admin\Notifications;

use Illuminate\Notifications\Notification;

/**
 * SOD-17 (detective control): role and user changes tell the Manager and every Super Admin.
 *
 * Stored on the `database` channel (the standard `notifications` table, `type` = this class, `data` = below), so the
 * in-app list and any e-mail relay of T-010 read the same rows. Nothing secret goes in `data`.
 * `event` is one of: role.change_requested, role.applied, role.rejected, role.cancelled, role.expired,
 * user.created, user.deactivated, user.reactivated, user.credentials_changed, user.forced_password_change_completed.
 */
class AdminChangeNotification extends Notification
{
    /** @param array<string, mixed> $data */
    public function __construct(public readonly string $event, public readonly array $data) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return ['event' => $this->event] + $this->data;
    }
}
