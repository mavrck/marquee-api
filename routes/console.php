<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

// Refresh every news source's headlines (as queued jobs). Failing feeds back off.
Schedule::command('news:collect')->everyTenMinutes()->withoutOverlapping();

// Sites change their icons: look again for logos that were found automatically.
Schedule::command('logo:find')->weekly()->withoutOverlapping();

// Remove interruptions that expired more than a day ago.
Schedule::command('model:prune')->daily();
