<?php

declare(strict_types=1);

namespace App\Actions\ViewingSession;

use App\Enums\SessionConfig;
use App\Models\ViewingSession;

final readonly class VerifyFingerprintAction
{
    public function execute(ViewingSession $session, string $ipAddress, string $userAgent): bool
    {
        return $session->ip_address === $ipAddress
            && $session->user_agent_hash === hash(SessionConfig::hashAlgorithm(), $userAgent);
    }
}
