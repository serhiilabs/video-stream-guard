<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\FileStreamServiceInterface;
use App\Contracts\HlsPlaylistServiceInterface;
use App\Contracts\ViewingSessionServiceInterface;
use App\Services\FileStreamService;
use App\Services\HlsPlaylistService;
use App\Services\ViewingSessionService;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ViewingSessionServiceInterface::class, ViewingSessionService::class);
        $this->app->bind(HlsPlaylistServiceInterface::class, HlsPlaylistService::class);
        $this->app->bind(FileStreamServiceInterface::class, FileStreamService::class);
    }

    public function boot(): void
    {
        JsonResource::withoutWrapping();
    }
}
