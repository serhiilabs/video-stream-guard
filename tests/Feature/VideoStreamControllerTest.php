<?php

declare(strict_types=1);

use App\Enums\HttpHeader;
use App\Enums\SessionConfig;
use App\Models\Video;
use App\Models\ViewingSession;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

beforeEach(function (): void {
    $this->testPath = storage_path('app/videos/stream-test');

    if (! is_dir($this->testPath)) {
        mkdir($this->testPath, 0755, true);
    }

    $this->video = Video::factory()->create([
        'path' => 'videos/stream-test',
        'segments_count' => 3,
    ]);

    $this->validToken = Str::random(SessionConfig::tokenLength());

    $this->session = ViewingSession::factory()
        ->forVideo($this->video)
        ->withFingerprint('127.0.0.1', 'TestBrowser/1.0')
        ->create(['token' => $this->validToken]);

    file_put_contents($this->testPath.'/playlist.m3u8', "#EXTM3U\n#EXT-X-VERSION:3\n#EXTINF:6,\nsegment_000.ts\n#EXT-X-ENDLIST");
    file_put_contents($this->testPath.'/segment_000.ts', 'fake segment data 000');
    file_put_contents($this->testPath.'/segment_001.ts', 'fake segment data 001');
    file_put_contents($this->testPath.'/segment_002.ts', 'fake segment data 002');
});

afterEach(function (): void {
    File::deleteDirectory(storage_path('app/videos/stream-test'));
});

test('playlist returns correct content type', function (): void {
    $response = $this->withHeaders([
        'User-Agent' => 'TestBrowser/1.0',
    ])->get('/api/stream/'.$this->validToken.'/playlist');

    $response->assertOk()
        ->assertHeader('Content-Type', HttpHeader::CONTENT_TYPE_HLS_PLAYLIST->value);
});

test('playlist returns cache control headers', function (): void {
    $response = $this->withHeaders([
        'User-Agent' => 'TestBrowser/1.0',
    ])->get('/api/stream/'.$this->validToken.'/playlist');

    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->get('Cache-Control'))->toContain('no-cache');
});

test('playlist contains signed segment urls', function (): void {
    $response = $this->withHeaders([
        'User-Agent' => 'TestBrowser/1.0',
    ])->get('/api/stream/'.$this->validToken.'/playlist');

    $content = $response->getContent();

    expect($content)->toContain('#EXTM3U')
        ->and($content)->toContain('signature=');
});

test('segment returns video content with valid signature', function (): void {
    $url = URL::temporarySignedRoute(
        'stream.segment',
        now()->addMinutes(5),
        ['token' => $this->validToken, 'segment' => 0]
    );

    $response = $this->withHeaders([
        'User-Agent' => 'TestBrowser/1.0',
    ])->get($url);

    $response->assertOk()
        ->assertHeader('Content-Type', HttpHeader::CONTENT_TYPE_MPEG_TS->value);
});

test('segment returns correct content length', function (): void {
    $url = URL::temporarySignedRoute(
        'stream.segment',
        now()->addMinutes(5),
        ['token' => $this->validToken, 'segment' => 0]
    );

    $response = $this->withHeaders([
        'User-Agent' => 'TestBrowser/1.0',
    ])->get($url);

    $expectedSize = strlen('fake segment data 000');
    $response->assertHeader('Content-Length', (string) $expectedSize);
});

test('segment updates last_segment on session', function (): void {
    $url = URL::temporarySignedRoute(
        'stream.segment',
        now()->addMinutes(5),
        ['token' => $this->validToken, 'segment' => 2]
    );

    $this->withHeaders([
        'User-Agent' => 'TestBrowser/1.0',
    ])->get($url);

    $this->session->refresh();
    expect($this->session->last_segment)->toBe(2);
});

test('segment returns 400 for segment exceeding count', function (): void {
    $url = URL::temporarySignedRoute(
        'stream.segment',
        now()->addMinutes(5),
        ['token' => $this->validToken, 'segment' => 10]
    );

    $response = $this->withHeaders([
        'User-Agent' => 'TestBrowser/1.0',
    ])->get($url);

    $response->assertBadRequest()
        ->assertJson(['error' => 'Invalid segment number']);
});

test('segment returns 404 when file does not exist', function (): void {
    $this->video->update(['segments_count' => 100]);

    $url = URL::temporarySignedRoute(
        'stream.segment',
        now()->addMinutes(5),
        ['token' => $this->validToken, 'segment' => 50]
    );

    $response = $this->withHeaders([
        'User-Agent' => 'TestBrowser/1.0',
    ])->get($url);

    $response->assertNotFound()
        ->assertJson(['error' => 'Segment not found']);
});

test('segment has nosniff header', function (): void {
    $url = URL::temporarySignedRoute(
        'stream.segment',
        now()->addMinutes(5),
        ['token' => $this->validToken, 'segment' => 0]
    );

    $response = $this->withHeaders([
        'User-Agent' => 'TestBrowser/1.0',
    ])->get($url);

    $response->assertHeader('X-Content-Type-Options', 'nosniff');
});

test('segment has cache control headers', function (): void {
    $url = URL::temporarySignedRoute(
        'stream.segment',
        now()->addMinutes(5),
        ['token' => $this->validToken, 'segment' => 0]
    );

    $response = $this->withHeaders([
        'User-Agent' => 'TestBrowser/1.0',
    ])->get($url);

    expect($response->headers->get('Cache-Control'))->toContain('no-store');
});

test('segment streams actual file content', function (): void {
    $url = URL::temporarySignedRoute(
        'stream.segment',
        now()->addMinutes(5),
        ['token' => $this->validToken, 'segment' => 1]
    );

    $response = $this->withHeaders([
        'User-Agent' => 'TestBrowser/1.0',
    ])->get($url);

    $response->assertOk();

    $streamedContent = '';
    ob_start();
    $response->sendContent();
    $streamedContent = ob_get_clean();

    expect($streamedContent)->toBe('fake segment data 001');
});
