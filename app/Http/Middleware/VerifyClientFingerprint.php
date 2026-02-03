<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Actions\ViewingSession\VerifyFingerprintAction;
use App\Models\ViewingSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class VerifyClientFingerprint
{
    public function __construct(
        private VerifyFingerprintAction $verifyFingerprint,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        /** @var ViewingSession|null $session */
        $session = $request->attributes->get('viewing_session');

        if ($session === null) {
            return response()->json(['error' => 'Session not found'], Response::HTTP_FORBIDDEN);
        }

        $ipAddress = $request->ip() ?? '';
        $userAgent = $request->userAgent() ?? '';

        if (! $this->verifyFingerprint->execute($session, $ipAddress, $userAgent)) {
            return response()->json(['error' => 'Client fingerprint mismatch'], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
