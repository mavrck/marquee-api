<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

// Refresh every news source's headlines (as queued jobs). Failing feeds back off.
Schedule::command('news:collect')->everyTenMinutes()->withoutOverlapping();

// Sites change their icons: look again for logos that were found automatically.
Schedule::command('logo:find')->weekly()->withoutOverlapping();

// Severe weather alerts for each weather alert source, as interruptions.
Schedule::command('weather:alerts')->everyFiveMinutes()->withoutOverlapping();

// Upcoming calendar events, as interruptions shortly before they start.
Schedule::command('calendars:sync')->everyFiveMinutes()->withoutOverlapping();

// Remove interruptions that expired more than a day ago.
Schedule::command('model:prune')->daily();
