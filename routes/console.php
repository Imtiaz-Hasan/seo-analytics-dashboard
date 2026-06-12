<?php

use Illuminate\Support\Facades\Schedule;

// Daily Search Console sync for every connected site (no-op in demo mode), then
// evaluate alert rules. Run by the `scheduler` container (php artisan schedule:work).
Schedule::command('seo:sync-all')->dailyAt('05:00')->withoutOverlapping();
Schedule::command('alerts:check')->dailyAt('06:00');
