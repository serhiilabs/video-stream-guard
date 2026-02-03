<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Contracts\ViewingSessionServiceInterface;
use App\Enums\SessionConfig;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ValidateViewingSession
{
    public function __construct(
        private readonly ViewingSessionServiceInterface $sessionService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->route('token');

        if (! is_string($token) || $token === '') {
            return response()->json(['error' => 'Session token required'], Response::HTTP_BAD_REQUEST);
        }

        if (strlen($token) !== SessionConfig::tokenLength() || ! ctype_alnum($token)) {
            return response()->json(['error' => 'Invalid token format'], Response::HTTP_BAD_REQUEST);
        }

        $session = $this->sessionService->findByToken($token);

        if ($session === null) {
            return response()->json(['error' => 'Invalid session'], Response::HTTP_FORBIDDEN);
        }

        if ($session->isExpired()) {
            return response()->json(['error' => 'Session expired'], Response::HTTP_FORBIDDEN);
        }

        $request->attributes->set('viewing_session', $session);

        return $next($request);
    }
}
