<?php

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
