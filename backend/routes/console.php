<?php

use App\Domain\Fleet\Models\AppSetting;
use App\Domain\Readiness\Jobs\RecheckTripReadiness;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Four-eyes role changes expire after 24 h (T-053, T-045 review F5).
Schedule::command('dms:expire-role-changes')->hourly();

// ERP pull (T-072). Every minute; the command decides if a run is due (connection interval) and refuses the mock in production.
Schedule::command('dms:erp-sync')->everyMinute()->withoutOverlapping(15);
// Daily readiness re-check of approved plans (T-066, FR-025b); time from app_settings.daily_recheck_time (default 01:00).
Schedule::call(fn () => app()->call([new RecheckTripReadiness, 'handle']))
    ->name('dms:recheck-readiness')
    ->dailyAt((static function (): string {
        try {
            $time = AppSetting::valueOr('daily_recheck_time', '01:00');
        } catch (Throwable) {
            return '01:00'; // table missing during first migrate
        }

        return is_string($time) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time) ? $time : '01:00';
    })())
    ->withoutOverlapping();
