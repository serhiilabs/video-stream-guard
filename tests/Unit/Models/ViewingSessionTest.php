<?php

declare(strict_types=1);

use App\Models\Video;
use App\Models\ViewingSession;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

test('is expired returns true when expires_at is in the past', function (): void {
    $session = ViewingSession::factory()->expired()->create();

    expect($session->isExpired())->toBeTrue();
});

test('is expired returns false when expires_at is in the future', function (): void {
    $session = ViewingSession::factory()->create([
        'expires_at' => now()->addHour(),
    ]);

    expect($session->isExpired())->toBeFalse();
});

test('belongs to video relationship', function (): void {
    $video = Video::factory()->create();
    $session = ViewingSession::factory()->forVideo($video)->create();

    expect($session->video())->toBeInstanceOf(BelongsTo::class)
        ->and($session->video)->toBeInstanceOf(Video::class)
        ->and($session->video->id)->toBe($video->id);
});

test('prunable returns sessions expired more than configured minutes ago', function (): void {
    $activeSession = ViewingSession::factory()->create([
        'expires_at' => now()->addHour(),
    ]);

    $recentlyExpired = ViewingSession::factory()->create([
        'expires_at' => now()->subMinutes(30),
    ]);

    $oldExpired = ViewingSession::factory()->create([
        'expires_at' => now()->subMinutes(120),
    ]);

    $prunable = ViewingSession::query()
        ->whereIn('id', [$activeSession->id, $recentlyExpired->id, $oldExpired->id])
        ->where('expires_at', '<', now()->subMinutes((int) config('streaming.prune_after_minutes')))
        ->get();

    expect($prunable)->toHaveCount(1)
        ->and($prunable->first()->id)->toBe($oldExpired->id);
});

test('default last_segment is zero', function (): void {
    $session = ViewingSession::factory()->create();

    expect($session->last_segment)->toBe(0);
});

test('prunable query returns builder instance', function (): void {
    $session = ViewingSession::factory()->create();

    $prunableQuery = $session->prunable();

    expect($prunableQuery)->toBeInstanceOf(Builder::class);
});

test('prunable uses config value for prune time', function (): void {
    config(['streaming.prune_after_minutes' => 120]);

    $notPrunable = ViewingSession::factory()->create([
        'expires_at' => now()->subMinutes(60),
    ]);

    $prunable = ViewingSession::factory()->create([
        'expires_at' => now()->subMinutes(180),
    ]);

    $prunableIds = (new ViewingSession)->prunable()->pluck('id')->toArray();

    expect($prunableIds)->toContain($prunable->id)
        ->and($prunableIds)->not->toContain($notPrunable->id);
});

test('active session is not prunable', function (): void {
    $activeSession = ViewingSession::factory()->create([
        'expires_at' => now()->addHour(),
    ]);

    $prunableIds = (new ViewingSession)->prunable()->pluck('id')->toArray();

    expect($prunableIds)->not->toContain($activeSession->id);
});

test('uses uuid as primary key', function (): void {
    $session = ViewingSession::factory()->create();

    expect($session->id)->toBeString()
        ->and(strlen($session->id))->toBe(36);
});

test('casts expires_at to datetime', function (): void {
    $session = ViewingSession::factory()->create();

    expect($session->expires_at)->toBeInstanceOf(\Illuminate\Support\Carbon::class);
});

test('casts last_segment to integer', function (): void {
    $session = ViewingSession::factory()->create(['last_segment' => 5]);

    expect($session->last_segment)->toBeInt();
});
