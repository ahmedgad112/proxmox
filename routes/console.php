<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

/*
|--------------------------------------------------------------------------
| Scheduled tasks
|--------------------------------------------------------------------------
|
| In Laravel 11+, schedules are registered in bootstrap/app.php via
| Application::configure(...)->withSchedule(...). This project runs
| `proxmox:sync-vms` every five minutes there.
|
| Cron (production): * * * * * cd /path-to-your-project && php artisan schedule:run >> /dev/null 2>&1
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
