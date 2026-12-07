<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('app:fetch-astro')->daily();
Schedule::command('app:fetch-bible-daily-verse')->daily();
Schedule::command('app:clean-short-url')->everyMinute();
