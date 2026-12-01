<?php

use Illuminate\Support\Facades\Schedule;

// Web Push appointment reminders. Production cron: * * * * * php artisan schedule:run
Schedule::command('appointments:send-reminders')->everyMinute()->withoutOverlapping();
