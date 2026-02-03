<?php

declare(strict_types=1);

namespace App\Data;

use Illuminate\Http\Request;

final readonly class CreateSessionData
{
    public function __construct(
        public string $ipAddress,
        public string $userAgent,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            ipAddress: $request->ip() ?? '',
            userAgent: $request->userAgent() ?? '',
        );
    }
}
