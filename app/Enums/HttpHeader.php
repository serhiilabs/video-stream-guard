<?php

declare(strict_types=1);

namespace App\Enums;

enum HttpHeader: string
{
    case CONTENT_TYPE_HLS_PLAYLIST = 'application/vnd.apple.mpegurl';
    case CONTENT_TYPE_MPEG_TS = 'video/mp2t';
    case CACHE_CONTROL_NO_STORE = 'no-store, no-cache, must-revalidate';
}
