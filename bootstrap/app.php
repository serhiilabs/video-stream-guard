<?php

use App\Http\Middleware\PreventHotlinking;
use App\Http\Middleware\ValidateSegmentSignature;
use App\Http\Middleware\ValidateViewingSession;
use App\Http\Middleware\VerifyClientFingerprint;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'viewing.session' => ValidateViewingSession::class,
            'viewing.fingerprint' => VerifyClientFingerprint::class,
            'viewing.hotlink' => PreventHotlinking::class,
            'viewing.signature' => ValidateSegmentSignature::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
