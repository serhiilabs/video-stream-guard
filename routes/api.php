<?php

declare(strict_types=1);

use App\Http\Controllers\VideoSessionController;
use App\Http\Controllers\VideoStreamController;
use Illuminate\Support\Facades\Route;

Route::post('/videos/{video}/session', [VideoSessionController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('videos.session.store');

Route::middleware(['viewing.session', 'viewing.fingerprint', 'viewing.hotlink'])->group(function (): void {
    Route::get('/stream/{token}/playlist', [VideoStreamController::class, 'playlist'])
        ->name('stream.playlist');

    Route::get('/stream/{token}/segment/{segment}', [VideoStreamController::class, 'segment'])
        ->where('segment', '[0-9]+')
        ->middleware('viewing.signature')
        ->name('stream.segment');
});
