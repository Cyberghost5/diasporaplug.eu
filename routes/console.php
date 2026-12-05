<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('subscriptions:charge-due-trials')->hourly();
Schedule::command('subscriptions:renew-due')->hourly();
Schedule::command('escrow:auto-release')->hourly();
