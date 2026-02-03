<?php

declare(strict_types=1);

namespace App\Enums;

enum StreamingConfig: int
{
    case DEFAULT_SESSION_TTL_MINUTES = 30;
    case DEFAULT_SEGMENT_URL_TTL_SECONDS = 10;
    case DEFAULT_SEGMENT_DURATION_SECONDS = 6;
    case DEFAULT_PRUNE_AFTER_MINUTES = 60;
    case SEGMENT_FILENAME_PADDING = 3;
}
