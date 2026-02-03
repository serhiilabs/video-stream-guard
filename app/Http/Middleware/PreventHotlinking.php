<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class PreventHotlinking
{
    public function handle(Request $request, Closure $next): Response
    {
        $referer = $request->header('Referer');

        if ($referer === null) {
            return $next($request);
        }

        $allowedHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $refererHost = parse_url($referer, PHP_URL_HOST);

        if ($refererHost !== $allowedHost) {
            return response()->json(['error' => 'Hotlinking not allowed'], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
