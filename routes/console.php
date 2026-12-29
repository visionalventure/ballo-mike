<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('auth:clear-resets')->daily();
Schedule::command('listings:expire')->hourly();
Schedule::command('verification:purge')->daily();
Schedule::command('media:purge')->daily();
// Catches anything the change hooks miss, such as a listing or legal approval running out.
Schedule::command('search:sync')->everyTenMinutes()->withoutOverlapping();
Schedule::command('search:alerts')->dailyAt('08:17');
Schedule::command('staff:remind')->twiceDaily(8, 15);
Schedule::command('horizon:snapshot')->everyFiveMinutes();
