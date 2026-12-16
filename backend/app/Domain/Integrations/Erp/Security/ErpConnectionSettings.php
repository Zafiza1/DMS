<?php

namespace App\Domain\Integrations\Erp\Security;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Integrations\Models\ErpConnection;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Super Admin changes to the ERP connection (ADR-0005 D9). Writes only through the model, so its "host changed"
 * hook cannot be bypassed. The secret is write-only: it is set with forceFill, never read back, never audited.
 */
class ErpConnectionSettings
{
    public function __construct(private readonly ErpUrlPolicy $policy) {}

    public function current(): ?ErpConnection
    {
        return ErpConnection::query()->where('system', (string) config('erp.system'))->first();
    }

    /**
     * @param  array{base_url: string, auth_type: string, is_active: bool, interval_minutes: int, secret?: ?string}  $data
     *
     * @throws ErpConnectionProblem
     */
    public function save(User $actor, array $data): ErpConnection
    {
        try {
            $target = $this->policy->validate($data['base_url']);
        } catch (ErpUrlRejected $e) {
            throw ErpConnectionProblem::urlRejected($e);
        }
        $secret = isset($data['secret']) && $data['secret'] !== '' ? (string) $data['secret'] : null;

        return DB::transaction(function () use ($actor, $data, $target, $secret) {
            $connection = ErpConnection::query()->where('system', (string) config('erp.system'))->lockForUpdate()->first();
            $isNew = $connection === null;
            $connection ??= new ErpConnection;

            $hostChanged = ! $isNew && ErpUrlPolicy::identityOf($connection->base_url) !== $target->identity();
            if ($hostChanged && $secret === null) {
                throw ErpConnectionProblem::secretRequired();
            }

            $before = $isNew ? null : $this->snapshot($connection);
            $connection->fill([
                'base_url' => $target->baseUrl(),
                'auth_type' => $data['auth_type'],
                'is_active' => $data['is_active'],
                'interval_minutes' => $data['interval_minutes'],
            ]);
            if ($isNew) {
                $connection->forceFill(['system' => (string) config('erp.system')]);
            }
            $connection->forceFill(['updated_by' => $actor->id]);
            if ($secret !== null) {
                $connection->forceFill(['secret' => $secret, 'secret_changed_at' => now()]);
            }
            $connection->save();

            AuditLogger::record(
                $isNew ? 'erp.connection.created' : 'erp.connection.updated',
                $connection,
                $before,
                $this->snapshot($connection) + ['secret_changed' => $secret !== null],
            );

            return $connection->refresh();
        });
    }

    /** Explicit whitelist: the audit payload never goes through toArray, so the secret column cannot ride along. */
    private function snapshot(ErpConnection $connection): array
    {
        return [
            'system' => $connection->system, 'base_url' => $connection->base_url, 'auth_type' => $connection->auth_type,
            'is_active' => (bool) $connection->is_active, 'interval_minutes' => (int) $connection->interval_minutes,
            'has_secret' => $connection->hasSecret(),
        ];
    }
}
