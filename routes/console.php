<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Cần cron trên server: * * * * * cd /đường-dẫn-dự-án && php artisan schedule:run >> /dev/null 2>&1
Schedule::command('app:backup-database')->dailyAt('03:00');
Schedule::command('queue:prune-failed --hours=720')->weekly();
