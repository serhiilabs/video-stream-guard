<?php

declare(strict_types=1);

use App\Http\Middleware\ValidateSegmentSignature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

test('rejects request without signature', function (): void {
    $middleware = new ValidateSegmentSignature;

    $request = Request::create('/api/stream/token/segment/0', 'GET');

    $response = $middleware->handle($request, fn () => response('OK'));

    expect($response->getStatusCode())->toBe(403)
        ->and($response->getContent())->toContain('Invalid or expired signature');
});

test('rejects request with invalid signature', function (): void {
    $middleware = new ValidateSegmentSignature;

    $request = Request::create('/api/stream/token/segment/0?signature=invalid', 'GET');

    $response = $middleware->handle($request, fn () => response('OK'));

    expect($response->getStatusCode())->toBe(403);
});

test('accepts request with valid signature', function (): void {
    $middleware = new ValidateSegmentSignature;

    $signedUrl = URL::temporarySignedRoute(
        'stream.segment',
        now()->addMinutes(5),
        ['token' => 'test', 'segment' => 0]
    );

    $request = Request::create($signedUrl, 'GET');

    $response = $middleware->handle($request, fn () => response('OK'));

    expect($response->getStatusCode())->toBe(200)
        ->and($response->getContent())->toBe('OK');
});

test('rejects request with expired signature', function (): void {
    $middleware = new ValidateSegmentSignature;

    $signedUrl = URL::temporarySignedRoute(
        'stream.segment',
        now()->subMinute(),
        ['token' => 'test', 'segment' => 0]
    );

    $request = Request::create($signedUrl, 'GET');

    $response = $middleware->handle($request, fn () => response('OK'));

    expect($response->getStatusCode())->toBe(403);
});
