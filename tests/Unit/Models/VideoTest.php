<?php

declare(strict_types=1);

use App\Models\Video;
use App\Models\ViewingSession;
use Illuminate\Database\Eloquent\Relations\HasMany;

test('has many viewing sessions relationship', function (): void {
    $video = Video::factory()->create();

    expect($video->viewingSessions())->toBeInstanceOf(HasMany::class);
});

test('casts duration to integer', function (): void {
    $video = Video::factory()->create(['duration' => 120]);

    expect($video->duration)->toBeInt();
});

test('casts segments_count to integer', function (): void {
    $video = Video::factory()->create(['segments_count' => 10]);

    expect($video->segments_count)->toBeInt();
});

test('has fillable attributes', function (): void {
    $video = Video::factory()->create([
        'title' => 'Test Video',
        'path' => 'videos/test',
        'duration' => 120,
        'segments_count' => 10,
    ]);

    expect($video->title)->toBe('Test Video')
        ->and($video->path)->toBe('videos/test')
        ->and($video->duration)->toBe(120)
        ->and($video->segments_count)->toBe(10);
});

test('uses uuid as primary key', function (): void {
    $video = Video::factory()->create();

    expect($video->id)->toBeString()
        ->and(strlen($video->id))->toBe(36);
});

test('viewing sessions relationship returns sessions', function (): void {
    $video = Video::factory()->create();
    ViewingSession::factory()->forVideo($video)->count(3)->create();

    expect($video->viewingSessions)->toHaveCount(3);
});
