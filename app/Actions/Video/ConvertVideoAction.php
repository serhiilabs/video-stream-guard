<?php

declare(strict_types=1);

namespace App\Actions\Video;

use App\Exceptions\ConversionException;
use App\Models\Video;
use Illuminate\Support\Facades\Process;

final readonly class ConvertVideoAction
{
    public function execute(Video $video): ConversionResult
    {
        $paths = $this->buildPaths($video);

        $this->ensureSourceExists($paths->source);
        $this->ensureOutputDirectoryExists($paths->outputDir);
        $this->convert($paths, $this->getSegmentDuration());

        return new ConversionResult(
            duration: $this->getDuration($paths->source),
            segmentsCount: $this->countSegments($paths->outputDir),
            outputPath: $this->getVideosPath().'/'.$video->id,
        );
    }

    private function buildPaths(Video $video): ConversionPaths
    {
        $outputDir = storage_path('app/'.$this->getVideosPath().'/'.$video->id);

        return new ConversionPaths(
            source: storage_path('app/'.$this->getSourcePath().'/'.$video->source_path),
            outputDir: $outputDir,
            playlist: $outputDir.'/playlist.m3u8',
            segmentPattern: $outputDir.'/segment_%03d.ts',
        );
    }

    private function ensureSourceExists(string $path): void
    {
        if (! file_exists($path)) {
            throw ConversionException::sourceNotFound($path);
        }
    }

    private function ensureOutputDirectoryExists(string $path): void
    {
        if (is_dir($path)) {
            return;
        }

        if (! mkdir($path, 0755, true)) {
            throw ConversionException::directoryCreationFailed($path);
        }
    }

    private function convert(ConversionPaths $paths, int $segmentDuration): void
    {
        $result = Process::run([
            'ffmpeg',
            '-i', $paths->source,
            '-codec:', 'copy',
            '-start_number', '0',
            '-hls_time', (string) $segmentDuration,
            '-hls_list_size', '0',
            '-hls_segment_filename', $paths->segmentPattern,
            '-f', 'hls',
            $paths->playlist,
        ]);

        if (! $result->successful()) {
            throw ConversionException::ffmpegFailed($result->errorOutput());
        }
    }

    private function getDuration(string $path): ?int
    {
        $result = Process::run([
            'ffprobe',
            '-v', 'error',
            '-show_entries', 'format=duration',
            '-of', 'default=noprint_wrappers=1:nokey=1',
            $path,
        ]);

        if (! $result->successful()) {
            return null;
        }

        return (int) round((float) trim($result->output()));
    }

    private function countSegments(string $outputDir): int
    {
        $segments = glob($outputDir.'/segment_*.ts');

        return $segments !== false ? count($segments) : 0;
    }

    private function getSourcePath(): string
    {
        return (string) config('streaming.source_path');
    }

    private function getVideosPath(): string
    {
        return (string) config('streaming.videos_path');
    }

    private function getSegmentDuration(): int
    {
        return (int) config('streaming.segment_duration');
    }
}
