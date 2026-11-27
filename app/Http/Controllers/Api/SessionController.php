<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\BusinessException;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * "Where you're logged in": browser sessions (database session driver) + API tokens.
 * Raw session ids are never exposed; each browser session is identified by a keyed hash.
 */
class SessionController extends ApiController
{
    /** GET /sessions */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $currentWeb = $this->currentWebSessionId($request);
        $currentToken = $this->currentTokenId($request);

        $web = $this->webSessionsSupported()
            ? DB::table('sessions')->where('user_id', $user->id)->orderByDesc('last_activity')->get()
                ->map(fn ($s) => [
                    'id' => 'web_'.$this->hash($s->id),
                    'type' => 'web',
                    'device' => self::describeAgent($s->user_agent),
                    'ip_address' => $s->ip_address,
                    'last_active_at' => Carbon::createFromTimestamp($s->last_activity)->toIso8601String(),
                    'is_current' => $currentWeb !== null && hash_equals($s->id, $currentWeb),
                ])
            : collect();

        $tokens = $user->tokens()->latest('id')->get()->map(fn (PersonalAccessToken $t) => [
            'id' => 'api_'.$t->id,
            'type' => 'api',
            'device' => 'API token: '.$t->name,
            'ip_address' => null,
            'last_active_at' => ($t->last_used_at ?? $t->created_at)?->toIso8601String(),
            'is_current' => $currentToken === $t->id,
        ]);

        return response()->json(['data' => $web->concat($tokens)->values()]);
    }

    /** DELETE /sessions/{id}: sign out one other browser session or API token. */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $user = $request->user();

        if (str_starts_with($id, 'api_')) {
            $token = $user->tokens()->whereKey((int) substr($id, 4))->first();
            if (! $token) {
                throw new BusinessException('Session not found.', 'SESSION_NOT_FOUND', 404);
            }
            if ($token->id === $this->currentTokenId($request)) {
                throw new BusinessException('Use logout to end your current session.', 'CANNOT_REVOKE_CURRENT');
            }
            $token->delete();
        } elseif (str_starts_with($id, 'web_') && $this->webSessionsSupported()) {
            $hash = substr($id, 4);
            $session = DB::table('sessions')->where('user_id', $user->id)->get(['id'])
                ->first(fn ($s) => hash_equals($this->hash($s->id), $hash));
            if (! $session) {
                throw new BusinessException('Session not found.', 'SESSION_NOT_FOUND', 404);
            }
            if ($session->id === $this->currentWebSessionId($request)) {
                throw new BusinessException('Use logout to end your current session.', 'CANNOT_REVOKE_CURRENT');
            }
            DB::table('sessions')->where('id', $session->id)->delete();
            $this->cycleRememberToken($user);
        } else {
            throw new BusinessException('Session not found.', 'SESSION_NOT_FOUND', 404);
        }

        AuditLog::record('auth.session_revoked', $user, ['session' => $id]);

        return response()->json(['message' => 'Session signed out.']);
    }

    /** POST /sessions/revoke-others: sign out everywhere except the current session. */
    public function revokeOthers(Request $request): JsonResponse
    {
        $user = $request->user();
        $count = 0;

        if ($this->webSessionsSupported()) {
            $count += DB::table('sessions')->where('user_id', $user->id)
                ->when($this->currentWebSessionId($request), fn ($q, $id) => $q->where('id', '!=', $id))
                ->delete();
            $this->cycleRememberToken($user);
        }
        $count += $user->tokens()
            ->when($this->currentTokenId($request), fn ($q, $id) => $q->whereKeyNot($id))
            ->delete();

        AuditLog::record('auth.sessions_revoked', $user, ['count' => $count]);

        return response()->json(['message' => "Signed out of {$count} other session(s).", 'revoked' => $count]);
    }

    private function webSessionsSupported(): bool
    {
        return config('session.driver') === 'database';
    }

    private function currentWebSessionId(Request $request): ?string
    {
        return $request->hasSession() && ! $this->currentTokenId($request) ? $request->session()->getId() : null;
    }

    private function currentTokenId(Request $request): ?int
    {
        $token = $request->user()->currentAccessToken();

        return $token instanceof PersonalAccessToken ? $token->id : null;
    }

    private function hash(string $sessionId): string
    {
        return substr(hash_hmac('sha256', $sessionId, (string) config('app.key')), 0, 24);
    }

    /** A "remember me" cookie would silently log a revoked browser back in, so rotate it. */
    private function cycleRememberToken(User $user): void
    {
        $user->forceFill(['remember_token' => Str::random(60)])->saveQuietly();
    }

    public static function describeAgent(?string $ua): string
    {
        $ua = (string) $ua;
        if ($ua === '') {
            return 'Unknown device';
        }
        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') => 'Opera',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'HeadlessChrome') => 'Headless Chrome',
            str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            default => 'Browser',
        };
        $os = match (true) {
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Mac OS X') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Unknown OS',
        };

        return "{$browser} on {$os}";
    }
}
