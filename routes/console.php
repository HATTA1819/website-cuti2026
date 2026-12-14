<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Backup database + foto profil setiap hari (dijalankan oleh Windows Task Scheduler via schedule:run)
Schedule::command('backup:database')
    ->dailyAt(config('backup.time'))
    ->withoutOverlapping();
