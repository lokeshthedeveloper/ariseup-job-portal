<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('credits:process-expiry')
    ->hourly()
    ->withoutOverlapping();

Schedule::command('subscriptions:process-expiry --grace-days=7')
    ->dailyAt('01:00')
    ->withoutOverlapping();

Schedule::command('permissions:process-expiry')
    ->hourly()
    ->withoutOverlapping();
