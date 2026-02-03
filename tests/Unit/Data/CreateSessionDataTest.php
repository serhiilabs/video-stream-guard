<?php

declare(strict_types=1);

use App\Data\CreateSessionData;
use Illuminate\Http\Request;

test('creates from constructor with correct values', function (): void {
    $data = new CreateSessionData('192.168.1.1', 'Mozilla/5.0');

    expect($data->ipAddress)->toBe('192.168.1.1')
        ->and($data->userAgent)->toBe('Mozilla/5.0');
});

test('creates from request with ip and user agent', function (): void {
    $request = Request::create('/test', 'POST', [], [], [], [
        'REMOTE_ADDR' => '10.0.0.1',
        'HTTP_USER_AGENT' => 'Test Browser/1.0',
    ]);

    $data = CreateSessionData::fromRequest($request);

    expect($data->ipAddress)->toBe('10.0.0.1')
        ->and($data->userAgent)->toBe('Test Browser/1.0');
});

test('extracts ip address from request', function (): void {
    $request = Request::create('/test', 'POST', [], [], [], [
        'REMOTE_ADDR' => '192.168.100.50',
    ]);

    $data = CreateSessionData::fromRequest($request);

    expect($data->ipAddress)->toBe('192.168.100.50');
});

test('extracts user agent from request', function (): void {
    $request = Request::create('/test', 'POST', [], [], [], [
        'REMOTE_ADDR' => '127.0.0.1',
        'HTTP_USER_AGENT' => 'Custom Agent/2.0',
    ]);

    $data = CreateSessionData::fromRequest($request);

    expect($data->userAgent)->toBe('Custom Agent/2.0');
});

test('data class is readonly', function (): void {
    $reflection = new ReflectionClass(CreateSessionData::class);

    expect($reflection->isReadOnly())->toBeTrue();
});
