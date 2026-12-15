<?php

use App\Http\Controllers\Api\V1\MediaController;
use App\Http\Controllers\Api\V1\SystemController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::get('/health', [SystemController::class, 'health'])->name('health');
    Route::get('/platforms', [SystemController::class, 'platforms'])->name('platforms');

    Route::middleware('throttle:30,1')->group(function () {
        Route::post('/media/analyze', [MediaController::class, 'analyze'])->name('media.analyze');
        Route::get('/media/{id}/formats', [MediaController::class, 'formats'])->name('media.formats');
        Route::post('/media/download', [MediaController::class, 'download'])->name('media.download');
        Route::get('/media/stream', [MediaController::class, 'streamMedia'])->name('media.stream');
        Route::post('/media/convert', [MediaController::class, 'convert'])->name('media.convert');
        Route::post('/media/inspect-upload', [MediaController::class, 'inspectUpload'])->name('media.inspect_upload');
    });

    Route::get('/jobs/{id}/status', [MediaController::class, 'jobStatus'])->name('jobs.status');
    Route::get('/jobs/{id}/stream', [MediaController::class, 'jobStream'])->name('jobs.stream');
    Route::post('/jobs/{id}/cancel', [MediaController::class, 'cancelJob'])->name('jobs.cancel');

    Route::get('/downloads/{token}', [MediaController::class, 'downloadFile'])->name('downloads.file');
});
