<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Nightly retention purge — real deletion of expired candidate data (RA 10173).
Schedule::command('suri:purge-recordings')->dailyAt('03:00')->onOneServer();
