<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('auth:clear-resets')->daily();
Schedule::command('listings:expire')->hourly();
Schedule::command('horizon:snapshot')->everyFiveMinutes();
