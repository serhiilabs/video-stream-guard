<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ValidateSegmentSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasValidSignature()) {
            return response()->json(['error' => 'Invalid or expired signature'], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
