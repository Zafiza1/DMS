<?php

namespace App\Domain\Integrations\Erp\Notifications;

use Illuminate\Notifications\Notification;

/** In-app (database channel) notice of an ERP pull event. Nothing from the ERP payload goes in `data`. */
class ErpEventNotification extends Notification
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
