<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Data retention (privacy policy: 12 months). Needs the Hostinger cron: `php artisan schedule:run` every minute.
Schedule::command('model:prune')->daily();
