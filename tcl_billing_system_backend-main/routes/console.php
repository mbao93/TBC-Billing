<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

app()->booted(function () {
    app(Schedule::class)
        ->command('subscriptions:notify-expiring')
        ->dailyAt('08:00');

    app(Schedule::class)
        ->command('subscriptions:expire')
        ->dailyAt('00:30');

    app(Schedule::class)
        ->command('adverts:expire')
        ->hourly();

    app(Schedule::class)
        ->command('ppv:expire')
        ->everyMinute();
});
