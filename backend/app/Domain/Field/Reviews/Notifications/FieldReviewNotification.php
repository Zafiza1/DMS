<?php

namespace App\Domain\Field\Reviews\Notifications;

use Illuminate\Notifications\Notification;

/** In-app notice for the field review and assist flows (T-076; T-010 may re-skin it). Database channel only, no e-mail. */
class FieldReviewNotification extends Notification
{
    /** @param  array<string, mixed>  $data */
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
