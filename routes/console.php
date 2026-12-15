<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use App\Services\Storage\TempStorageService;
use Illuminate\Support\Facades\Schedule;

Artisan::command('mediagrab:cleanup', function (TempStorageService $storage) {
    $count = $storage->cleanupExpired();
    $this->info("Cleaned up {$count} expired temp jobs/directories.");
})->purpose('Clean up expired temporary media files and failed jobs');

Schedule::command('mediagrab:cleanup')->everyTenMinutes();
