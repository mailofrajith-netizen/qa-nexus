<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Practice aid for timeouts & synchronization: when the testing API is enabled, an API
 * request carrying "X-Simulate-Delay: <ms>" (plus a valid X-Testing-Key) is held for that
 * long before it is processed (capped at 15 s). The applied delay is echoed back in the
 * X-Simulated-Delay response header.
 */
class SimulateLatency
{
    public function handle(Request $request, Closure $next): Response
    {
        $ms = (int) $request->header('X-Simulate-Delay', 0);
        if ($ms <= 0 || ! EnsureTestingApi::authorized($request)) {
            return $next($request);
        }

        $ms = min($ms, (int) config('services.testing_api.max_delay_ms'));
        usleep($ms * 1000);

        $response = $next($request);
        $response->headers->set('X-Simulated-Delay', (string) $ms);

        return $response;
    }
}
