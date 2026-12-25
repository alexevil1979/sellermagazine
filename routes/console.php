<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Schedule::command('payments:sync-pending')
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::command('fkwallet:sync-catalog')
    ->everyThirtyMinutes()
    ->withoutOverlapping();

Schedule::command('orders:retry-fkwallet-fulfillment')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('support:sync-inbox')
    ->everyTwoMinutes()
    ->withoutOverlapping();
