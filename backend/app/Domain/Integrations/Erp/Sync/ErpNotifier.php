<?php

namespace App\Domain\Integrations\Erp\Sync;

use App\Domain\Identity\Models\Role;
use App\Domain\Integrations\Erp\Notifications\ErpEventNotification;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

/**
 * In-app notification of the ERP pull to the Admin Distribusi (T-070 review F5): a new ERP revision waits in a warning
 * because the Admin edited the request by hand. Stored on the `database` channel like the other notifiers; e-mail is out
 * of scope (product-owner decision). `data` carries codes and ids only, never ERP content.
 */
class ErpNotifier
{
    public const REVISION_AVAILABLE = 'erp.revision_available';

    /** @param array<string, mixed> $data */
    public function notifyAdmins(string $event, array $data): int
    {
        $recipients = User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->where('code', Role::DIST_ADMIN)->whereNull('roles.retired_at'))
            ->orderBy('id')
            ->get();

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new ErpEventNotification($event, $data));
        }

        return $recipients->count();
    }
}
