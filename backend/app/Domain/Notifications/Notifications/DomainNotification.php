<?php

namespace App\Domain\Notifications\Notifications;

use Illuminate\Notifications\Notification;

/**
 * One in-app notification (T-010). Stored on the `database` channel, the standard `notifications` table.
 * `via()` is the extension point for an e-mail channel: it is intentionally `database` only (product decision
 * 2026-12-15: no SMTP for go-live). Nothing secret goes in `data`; `event` is a key of `lang/id/notifications.php`.
 */
class DomainNotification extends Notification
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
