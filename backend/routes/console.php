<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Four-eyes role changes expire after 24 h (T-053, T-045 review F5).
Schedule::command('dms:expire-role-changes')->hourly();
