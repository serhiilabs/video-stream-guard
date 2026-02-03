<?php

declare(strict_types=1);

use App\Enums\SessionConfig;
use App\Models\Video;

test('creates session for valid video', function (): void {
    $video = Video::factory()->create();

    $response = $this->postJson('/api/videos/'.$video->id.'/session');

    $response->assertCreated()
        ->assertJsonStructure([
            'token',
            'expires_at',
            'playlist_url',
        ]);
});

test('returns 404 for invalid video', function (): void {
    $response = $this->postJson('/api/videos/00000000-0000-0000-0000-000000000000/session');

    $response->assertNotFound();
});

test('session token has correct length', function (): void {
    $video = Video::factory()->create();

    $response = $this->postJson('/api/videos/'.$video->id.'/session');

    expect($response->json('token'))->toHaveLength(SessionConfig::tokenLength());
});

test('session token is alphanumeric', function (): void {
    $video = Video::factory()->create();

    $response = $this->postJson('/api/videos/'.$video->id.'/session');

    expect(ctype_alnum($response->json('token')))->toBeTrue();
});
