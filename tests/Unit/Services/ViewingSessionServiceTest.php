<?php

declare(strict_types=1);

use App\Contracts\ViewingSessionServiceInterface;
use App\Data\CreateSessionData;
use App\Enums\SessionConfig;
use App\Models\Video;

beforeEach(function (): void {
    $this->service = app(ViewingSessionServiceInterface::class);
});

test('creates session with correct data', function (): void {
    $video = Video::factory()->create();
    $data = new CreateSessionData('192.168.1.1', 'Mozilla/5.0');

    $session = $this->service->create($video, $data);

    expect($session->token)->toHaveLength(SessionConfig::tokenLength())
        ->and(ctype_alnum($session->token))->toBeTrue()
        ->and($session->ip_address)->toBe('192.168.1.1')
        ->and($session->user_agent_hash)->toBe(hash(SessionConfig::hashAlgorithm(), 'Mozilla/5.0'))
        ->and($session->isExpired())->toBeFalse();
});

test('finds session by token', function (): void {
    $video = Video::factory()->create();
    $data = new CreateSessionData('192.168.1.1', 'Mozilla/5.0');

    $created = $this->service->create($video, $data);
    $found = $this->service->findByToken($created->token);

    expect($found)->not->toBeNull()
        ->and($found->id)->toBe($created->id);
});

test('finds session with eager loaded video', function (): void {
    $video = Video::factory()->create();
    $data = new CreateSessionData('192.168.1.1', 'Mozilla/5.0');

    $created = $this->service->create($video, $data);
    $found = $this->service->findByToken($created->token);

    expect($found)->not->toBeNull()
        ->and($found->relationLoaded('video'))->toBeTrue()
        ->and($found->video->id)->toBe($video->id);
});

test('returns null for invalid token', function (): void {
    $found = $this->service->findByToken('a'.str_repeat('0', 63));

    expect($found)->toBeNull();
});

test('session detects expired state', function (): void {
    $video = Video::factory()->create();
    $data = new CreateSessionData('192.168.1.1', 'Mozilla/5.0');

    $session = $this->service->create($video, $data);

    expect($session->isExpired())->toBeFalse();

    $session->update(['expires_at' => now()->subMinute()]);

    expect($session->isExpired())->toBeTrue();
});

test('updates last segment', function (): void {
    $video = Video::factory()->create();
    $data = new CreateSessionData('192.168.1.1', 'Mozilla/5.0');

    $session = $this->service->create($video, $data);

    expect($session->last_segment)->toBe(0);

    $this->service->updateLastSegment($session, 5);
    $session->refresh();

    expect($session->last_segment)->toBe(5);
});
