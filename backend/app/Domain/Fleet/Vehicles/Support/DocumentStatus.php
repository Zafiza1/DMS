<?php

namespace App\Domain\Fleet\Vehicles\Support;

use App\Domain\Fleet\Models\AppSetting;
use App\Support\BusinessDay;
use Illuminate\Support\Carbon;

/** valid / expiring / expired for a vehicle document (SYSTEM-FLOW 7.2: valid through the expiry date inclusive). */
final class DocumentStatus
{
    public const VALID = 'valid';

    public const EXPIRING = 'expiring';

    public const EXPIRED = 'expired';

    public const DEFAULT_WINDOW_DAYS = 30;

    /** Warning window in days (OQ-4, `app_settings.document_warning_days`); a missing or bad value means 30. */
    public static function windowDays(): int
    {
        $days = AppSetting::valueOr('document_warning_days', self::DEFAULT_WINDOW_DAYS);

        return is_int($days) && $days >= 0 ? $days : self::DEFAULT_WINDOW_DAYS;
    }

    /** @return array{status: string|null, daysLeft: int|null} */
    public static function of(?Carbon $expiresOn, ?int $window = null, ?Carbon $today = null): array
    {
        if ($expiresOn === null) {
            return ['status' => null, 'daysLeft' => null];
        }
        $today = ($today ?? BusinessDay::today())->copy()->startOfDay();
        $left = (int) $today->diffInDays($expiresOn->copy()->startOfDay(), false);
        $window ??= self::windowDays();
        $status = $left < 0 ? self::EXPIRED : ($left <= $window ? self::EXPIRING : self::VALID);

        return ['status' => $status, 'daysLeft' => $left];
    }
}
