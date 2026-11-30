<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Auto-fail stuck generations (chat > 3 min, image/video > 90 min).
Schedule::command('app:cleanup-stuck-generations')->everyMinute();

// Dispatch due scheduled push notifications.
Schedule::command('app:send-scheduled-notifications')->everyMinute();
