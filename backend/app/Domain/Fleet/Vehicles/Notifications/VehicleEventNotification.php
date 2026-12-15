<?php

namespace App\Domain\Fleet\Vehicles\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Tells the Manager about a fleet event: EXPIRY_EDIT_NEAR_TRIP (API-SPEC 4a) or `vehicle.downtime_cleared` (SOD-09).
 * Stored on the `database` channel like AdminChangeNotification; nothing secret goes in `data`.
 */
class VehicleEventNotification extends Notification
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
