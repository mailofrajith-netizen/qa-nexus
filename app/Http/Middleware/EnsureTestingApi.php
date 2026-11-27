<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards /api/v1/testing/*. Responds 404 (as if the route did not exist) unless
 * TESTING_API_ENABLED=true and the request carries the right X-Testing-Key header.
 */
class EnsureTestingApi
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! self::authorized($request)) {
            return response()->json(['message' => 'Endpoint not found.', 'error_code' => 'NOT_FOUND'], 404);
        }

        return $next($request);
    }

    public static function authorized(Request $request): bool
    {
        $cfg = config('services.testing_api');
        $key = (string) $request->header('X-Testing-Key', '');

        return $cfg['enabled'] && filled($cfg['key']) && $key !== '' && hash_equals((string) $cfg['key'], $key);
    }
}
