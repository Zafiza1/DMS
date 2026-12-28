<?php

namespace App\Domain\Integrations\Erp\DeliveryStatus;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Integrations\Models\ErpConnection;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The one key of the ERP for `GET /erp/delivery-status`. It belongs to no user and opens nothing else. It is shown
 * once, when issued; a new one replaces the old one at once.
 */
class ErpStatusKey
{
    private const USED_EVERY_MINUTES = 5;

    /** @return string the key itself; it cannot be read again */
    public function issue(User $actor): string
    {
        $key = 'dms_'.Str::random(48);
        $this->store($actor, 'erp.status_key.issued', ['status_key_hash' => hash('sha256', $key), 'status_key_prefix' => substr($key, 0, 8), 'status_key_issued_at' => now()]);

        return $key;
    }

    public function revoke(User $actor): void
    {
        $this->store($actor, 'erp.status_key.revoked', ['status_key_hash' => null, 'status_key_prefix' => null, 'status_key_issued_at' => null]);
    }

    public function accepts(?string $key): bool
    {
        $connection = $key === null || $key === '' ? null : $this->connection()->first();
        if ($connection?->status_key_hash === null || ! hash_equals($connection->status_key_hash, hash('sha256', $key))) {
            return false;
        }
        if ($connection->status_key_used_at === null || $connection->status_key_used_at->lt(now()->subMinutes(self::USED_EVERY_MINUTES))) {
            $connection->timestamps = false;
            $connection->forceFill(['status_key_used_at' => now()])->save();
        }

        return true;
    }

    /** @param array<string, mixed> $columns */
    private function store(User $actor, string $action, array $columns): void
    {
        DB::transaction(function () use ($actor, $action, $columns): void {
            $connection = $this->connection()->lockForUpdate()->firstOrFail();
            $before = $connection->status_key_prefix;
            $connection->forceFill($columns + ['status_key_used_at' => null, 'updated_by' => $actor->id])->save();
            AuditLogger::record($action, $connection, ['prefix' => $before], ['prefix' => $columns['status_key_prefix']], $actor->id);
        });
    }

    private function connection()
    {
        return ErpConnection::query()->where('system', (string) config('erp.system'));
    }
}
