<?php

use Illuminate\Support\Facades\Schedule;

// cPanel: un singur cron pe minut →  php artisan schedule:run  (vezi docs/GHID-CPANEL.md).
Schedule::command('edoors:run outbox')->everyMinute()->withoutOverlapping(5);
Schedule::command('edoors:run kb-sync')->dailyAt('03:20')->withoutOverlapping(30);
Schedule::command('edoors:run retention')->dailyAt('03:40');
