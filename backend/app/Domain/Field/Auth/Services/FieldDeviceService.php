<?php

namespace App\Domain\Field\Auth\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Field\Models\FieldDevice;
use App\Domain\Identity\Auth\TokenIssuer;
use App\Models\User;
use App\Support\Errors\ApiProblem;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\NewAccessToken;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Field tokens and the device register (`field_devices`, DATABASE-SCHEMA 8.4; ADR-0006 D4, D12).
 *
 * A revoke applies to the DEVICE (`device_id`), not only to one user's row: a lost phone is shared by every user who
 * logged in on it, so all rows of that device id are marked and every token bound to it is deleted. Re-enable clears
 * the mark again. Rows keep ownership and revocation columns out of mass assignment (T-044 review F1): `forceFill`.
 */
class FieldDeviceService
{
    /** Active device rows kept per user (F6): the id is client chosen, so the oldest unrevoked rows are pruned beyond this. */
    public const MAX_DEVICES_PER_USER = 5;

    /** Serialises issue and revoke of one device id (F1, F6). PostgreSQL only; SQLite tests run one writer at a time. */
    private function lockDevice(string $deviceId): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::select('select pg_advisory_xact_lock(hashtext(?))', ['field-device:'.strtolower($deviceId)]);
        }
    }

    public function isRevoked(string $deviceId): bool
    {
        return FieldDevice::query()->where('device_id', $deviceId)->whereNotNull('revoked_at')->exists();
    }

    /**
     * One transaction: the previous token of this user on this device goes first (the partial unique index
     * `uq_pat_device` allows one), then the new field token is created through `TokenIssuer::issueField`, bound to
     * the device, and the register row is created or refreshed. Never call inside a cache-touching section
     * (LoginThrottle must be cleared before this runs).
     */
    public function issue(User $user, string $deviceId, ?string $deviceName): NewAccessToken
    {
        return DB::transaction(function () use ($user, $deviceId, $deviceName): NewAccessToken {
            $this->lockDevice($deviceId);
            if ($this->isRevoked($deviceId)) { // re-checked under the lock: a revoke that committed meanwhile wins (F1)
                throw ApiProblem::of('DEVICE_REVOKED');
            }

            PersonalAccessToken::query()
                ->where('tokenable_type', $user->getMorphClass())->where('tokenable_id', $user->getKey())
                ->where('device_id', $deviceId)->delete();

            $new = TokenIssuer::issueField($user, 'field');
            $new->accessToken->forceFill(['device_id' => $deviceId])->save();

            $device = FieldDevice::query()->where('user_id', $user->id)->where('device_id', $deviceId)->first() ?? new FieldDevice;
            if (! $device->exists) {
                $this->pruneOldDevices($user);
            }
            $device->forceFill([
                'user_id' => $user->id,
                'device_id' => $deviceId,
                'device_name' => $deviceName ?? $device->device_name,
                'token_id' => $new->accessToken->id,
                'first_seen_at' => $device->first_seen_at ?? now(),
                'last_seen_at' => now(),
            ])->save();

            return $new;
        });
    }

    private function pruneOldDevices(User $user): void
    {
        $old = FieldDevice::query()->where('user_id', $user->id)->whereNull('revoked_at')
            ->orderByDesc('last_seen_at')->orderByDesc('id')->get(['id', 'device_id'])->slice(self::MAX_DEVICES_PER_USER - 1);
        if ($old->isNotEmpty()) {
            PersonalAccessToken::query()->where('tokenable_type', $user->getMorphClass())->where('tokenable_id', $user->getKey())
                ->whereIn('device_id', $old->pluck('device_id')->all())->delete();
            FieldDevice::query()->whereIn('id', $old->pluck('id')->all())->delete();
        }
    }

    /** @return int tokens deleted */
    public function revoke(FieldDevice $device, User $actor, ?string $reason): int
    {
        return DB::transaction(function () use ($device, $actor, $reason): int {
            $this->lockDevice($device->device_id);
            $userIds = FieldDevice::query()->where('device_id', $device->device_id)->pluck('user_id')->all();
            $marked = FieldDevice::query()->where('device_id', $device->device_id)->whereNull('revoked_at')
                ->update(['revoked_at' => now(), 'revoked_by' => $actor->id, 'revoke_reason' => $reason]);
            $deleted = PersonalAccessToken::query()->where('device_id', $device->device_id)->delete();
            AuditLogger::record('field.device_revoked', $device, null, ['deviceId' => $device->device_id, 'reason' => $reason, 'tokensRevoked' => $deleted, 'userIds' => $userIds, 'rowsMarked' => $marked]);

            return $deleted;
        });
    }

    public function reenable(FieldDevice $device, User $actor): void
    {
        DB::transaction(function () use ($device, $actor): void {
            $this->lockDevice($device->device_id);
            FieldDevice::query()->where('device_id', $device->device_id)->whereNotNull('revoked_at')
                ->update(['revoked_at' => null, 'revoked_by' => null, 'revoke_reason' => null]);
            AuditLogger::record('field.device_reenabled', $device, null, ['deviceId' => $device->device_id, 'by' => $actor->id]);
        });
    }
}
