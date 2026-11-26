<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Blocks users that an admin has deactivated, even if they still hold a session/token. */
class EnsureActiveUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->status !== 'active') {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => 'Your account has been deactivated.', 'error_code' => 'USER_INACTIVE'], 403);
            }
            Auth::guard('web')->logout();
            $request->session()->invalidate();

            return redirect('/login')->withErrors(['email' => 'Your account has been deactivated. Contact support.']);
        }

        return $next($request);
    }
}
