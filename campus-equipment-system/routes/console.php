<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Automatically update overdue borrowing items every day at 12:05 AM.
Schedule::command('app:mark-overdue-borrowing-items')
    ->dailyAt('00:05')
    ->withoutOverlapping();

// Retry failed Module 3 damage report synchronization every 5 minutes.
Schedule::command('app:retry-damage-report-sync')
    ->everyFiveMinutes()
    ->withoutOverlapping();
