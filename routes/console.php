<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('auth:clear-resets')->daily();
Schedule::command('listings:expire')->hourly();
Schedule::command('verification:purge')->daily();
Schedule::command('media:purge')->daily();
Schedule::command('horizon:snapshot')->everyFiveMinutes();
