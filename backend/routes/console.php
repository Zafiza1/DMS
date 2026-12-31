<?php

use App\Domain\Fleet\Models\AppSetting;
use App\Domain\Readiness\Jobs\RecheckTripReadiness;
use App\Support\BusinessDay;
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
// Delivery steps of ERP sales orders, to the ERP.
Schedule::command('dms:erp-delivery-updates')->everyMinute()->withoutOverlapping(15);
// ERP master data (warehouses, sites, customers, employees) once a day at 02:10 WIB (the app runs in UTC).
Schedule::command('dms:erp-master-sync')->dailyAt('19:10')->withoutOverlapping(30);
// Daily readiness re-check of approved plans (T-066, FR-025b); time from app_settings.daily_recheck_time (WIB, default 01:00).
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
    ->timezone(BusinessDay::ZONE)
    ->withoutOverlapping();

// Retention (T-085, PC-05): expired Sanctum tokens 7 days after expires_at; the rest only deletes once its
// `retention.*` policy values are set in app_settings (APR-0009), as the table owner (see RetentionCommand).
Schedule::command('sanctum:prune-expired', ['--hours' => (int) config('retention.token_grace_hours', 168)])->dailyAt('02:10')->withoutOverlapping();
Schedule::command('dms:retention-prune')->dailyAt('02:30')->withoutOverlapping()
    ->when(fn (): bool => (bool) config('retention.in_app_scheduler', true));

// T-084 (PC-06, SECURITY-PLAN 8.3): alert rules AL-01..AL-14 every 5 minutes; weekly access report to the Manager.
Schedule::command('dms:security-alerts')->everyFiveMinutes()->withoutOverlapping(10);
Schedule::command('dms:security-weekly-report')->weeklyOn(1, '07:00')->withoutOverlapping();
