<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('madarij:test-reminders')->hourly()->withoutOverlapping();
Schedule::command('madarij:assignment-reminders')->hourly()->withoutOverlapping();
Schedule::command('madarij:trainee-reminders')->hourly()->withoutOverlapping();
