<?php

declare(strict_types=1);

use App\Enums\SessionConfig;
use App\Models\Video;
use App\Models\ViewingSession;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

beforeEach(function (): void {
    $this->video = Video::factory()->create(['segments_count' => 5]);

    $this->validToken = Str::random(SessionConfig::tokenLength());

    $this->session = ViewingSession::factory()
        ->forVideo($this->video)
        ->withFingerprint('127.0.0.1', 'TestBrowser/1.0')
        ->create(['token' => $this->validToken]);
});

test('rejects invalid token format', function (): void {
    $response = $this->get('/api/stream/invalid-token-with-dashes/playlist');

    $response->assertBadRequest()
        ->assertJson(['error' => 'Invalid token format']);
});

test('rejects invalid session token', function (): void {
    $nonExistentToken = Str::random(SessionConfig::tokenLength());

    $response = $this->get('/api/stream/'.$nonExistentToken.'/playlist');

    $response->assertForbidden()
        ->assertJson(['error' => 'Invalid session']);
});

test('rejects expired session', function (): void {
    $this->session->update(['expires_at' => now()->subMinute()]);

    $response = $this->withHeaders([
        'User-Agent' => 'TestBrowser/1.0',
    ])->get('/api/stream/'.$this->validToken.'/playlist');

    $response->assertForbidden()
        ->assertJson(['error' => 'Session expired']);
});

test('rejects mismatched ip', function (): void {
    $response = $this->withHeaders([
        'User-Agent' => 'TestBrowser/1.0',
    ])->withServerVariables([
        'REMOTE_ADDR' => '10.0.0.1',
    ])->get('/api/stream/'.$this->validToken.'/playlist');

    $response->assertForbidden()
        ->assertJson(['error' => 'Client fingerprint mismatch']);
});

test('rejects mismatched user agent', function (): void {
    $response = $this->withHeaders([
        'User-Agent' => 'DifferentBrowser/2.0',
    ])->get('/api/stream/'.$this->validToken.'/playlist');

    $response->assertForbidden()
        ->assertJson(['error' => 'Client fingerprint mismatch']);
});

test('rejects hotlink from different domain', function (): void {
    $response = $this->withHeaders([
        'User-Agent' => 'TestBrowser/1.0',
        'Referer' => 'https://evil-site.com/page',
    ])->get('/api/stream/'.$this->validToken.'/playlist');

    $response->assertForbidden()
        ->assertJson(['error' => 'Hotlinking not allowed']);
});

test('allows request without referer', function (): void {
    createTestPlaylist($this->video);

    $response = $this->withHeaders([
        'User-Agent' => 'TestBrowser/1.0',
    ])->get('/api/stream/'.$this->validToken.'/playlist');

    $response->assertOk();
});

test('allows request from same domain', function (): void {
    createTestPlaylist($this->video);

    $response = $this->withHeaders([
        'User-Agent' => 'TestBrowser/1.0',
        'Referer' => config('app.url').'/player',
    ])->get('/api/stream/'.$this->validToken.'/playlist');

    $response->assertOk();
});

test('rejects segment without signature', function (): void {
    $response = $this->withHeaders([
        'User-Agent' => 'TestBrowser/1.0',
    ])->get('/api/stream/'.$this->validToken.'/segment/0');

    $response->assertForbidden()
        ->assertJson(['error' => 'Invalid or expired signature']);
});

test('rejects segment with expired signature', function (): void {
    $url = URL::temporarySignedRoute(
        'stream.segment',
        now()->subSecond(),
        [
            'token' => $this->validToken,
            'segment' => 0,
        ]
    );

    $response = $this->withHeaders([
        'User-Agent' => 'TestBrowser/1.0',
    ])->get($url);

    $response->assertForbidden();
});

function createTestPlaylist(Video $video): void
{
    $path = storage_path('app/videos/test');
    if (! is_dir($path)) {
        mkdir($path, 0755, true);
    }

    $video->update(['path' => 'videos/test']);

    file_put_contents($path.'/playlist.m3u8', "#EXTM3U\n#EXT-X-VERSION:3\n#EXT-X-ENDLIST");
}
