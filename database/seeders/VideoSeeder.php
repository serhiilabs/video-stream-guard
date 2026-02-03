<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Video;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Process;
use RuntimeException;

final class VideoSeeder extends Seeder
{
    public function run(): void
    {
        $sourcePath = (string) config('streaming.source_path');
        $sourceFile = storage_path("app/$sourcePath/demo.mp4");

        if (! file_exists($sourceFile)) {
            $this->generateTestVideo($sourceFile);
        }

        $video = Video::firstOrCreate(
            ['title' => 'Demo Video'],
            [
                'source_path' => 'demo.mp4',
                'path' => '',
                'duration' => 30,
                'segments_count' => 0,
            ]
        );

        $videosPath = (string) config('streaming.videos_path');
        $playlistPath = storage_path('app/'.$videosPath.'/'.$video->id.'/playlist.m3u8');

        if (! file_exists($playlistPath)) {
            Artisan::call('video:convert', ['video' => $video->id]);
        }
    }

    private function generateTestVideo(string $fullPath): void
    {
        $dir = dirname($fullPath);

        if (! is_dir($dir) && ! mkdir($dir, 0755, true)) {
            throw new RuntimeException('Failed to create directory: '.$dir);
        }

        $result = Process::run([
            'ffmpeg',
            '-f', 'lavfi',
            '-i', 'testsrc=duration=30:size=1280x720:rate=30',
            '-f', 'lavfi',
            '-i', 'sine=frequency=440:duration=30',
            '-c:v', 'libx264',
            '-c:a', 'aac',
            '-pix_fmt', 'yuv420p',
            '-y',
            $fullPath,
        ]);

        if (! $result->successful()) {
            throw new RuntimeException('Failed to generate test video: '.$result->errorOutput());
        }
    }
}
