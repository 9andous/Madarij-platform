<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('madarij:test-reminders')->hourly()->withoutOverlapping();
Schedule::command('madarij:assignment-reminders')->hourly()->withoutOverlapping();
Schedule::command('madarij:trainee-reminders')->hourly()->withoutOverlapping();
