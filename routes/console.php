<?php

use App\Jobs\CleanupTempUploadsJob;
use App\Jobs\DeleteCompletedCampaignsJob;
use App\Jobs\MaintainCampaignsJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('media:track-failed-uploads')->weekly();

Schedule::job(new MaintainCampaignsJob)->everyFifteenMinutes();

Schedule::job(DeleteCompletedCampaignsJob::class)->cron('0 */12 * * *');

Schedule::job(new CleanupTempUploadsJob)->hourly();

Schedule::command('media:cleanup-unpaid')->everyFifteenMinutes();
