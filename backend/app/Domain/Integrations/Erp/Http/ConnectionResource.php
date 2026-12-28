<?php

namespace App\Domain\Integrations\Erp\Http;

use App\Domain\Integrations\Models\ErpConnection;

/** Read shape of the connection (API-SPEC 5.8). Built field by field: the secret column is never touched. */
class ConnectionResource
{
    /** @return array<string, mixed> */
    public static function shape(?ErpConnection $connection): array
    {
        return [
            'system' => $connection->system ?? (string) config('erp.system'),
            'baseUrl' => $connection?->base_url,
            'authType' => $connection?->auth_type,
            'hasSecret' => $connection?->hasSecret() ?? false,
            'secretChangedAt' => $connection?->secret_changed_at?->toIso8601String(),
            'statusKey' => $connection?->status_key_prefix === null ? null : [
                'prefix' => $connection->status_key_prefix,
                'issuedAt' => $connection->status_key_issued_at?->toIso8601String(),
                'lastUsedAt' => $connection->status_key_used_at?->toIso8601String(),
            ],
            'isActive' => (bool) ($connection?->is_active ?? false),
            'intervalMinutes' => (int) ($connection?->interval_minutes ?? 15),
        ];
    }
}
