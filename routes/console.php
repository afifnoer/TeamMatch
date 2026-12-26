<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('competitions:auto-close')
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::command('requests:auto-expire')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

Schedule::command('auth:purge-expired-otps')
    ->hourly()
    ->withoutOverlapping();
