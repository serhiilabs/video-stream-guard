<?php

declare(strict_types=1);

use App\Enums\StreamingConfig;

return [
    'session_ttl' => (int) env('VIEWING_SESSION_TTL', StreamingConfig::DEFAULT_SESSION_TTL_MINUTES->value),
    'segment_url_ttl' => (int) env('SEGMENT_URL_TTL', StreamingConfig::DEFAULT_SEGMENT_URL_TTL_SECONDS->value),
    'segment_duration' => (int) env('HLS_SEGMENT_DURATION', StreamingConfig::DEFAULT_SEGMENT_DURATION_SECONDS->value),
    'prune_after_minutes' => (int) env('SESSION_PRUNE_AFTER_MINUTES', StreamingConfig::DEFAULT_PRUNE_AFTER_MINUTES->value),
    'videos_path' => env('VIDEOS_PATH', 'videos'),
    'source_path' => env('SOURCE_PATH', 'source'),
];
