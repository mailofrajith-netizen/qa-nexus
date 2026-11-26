<?php

namespace App\Http\Controllers\Api;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends ApiController
{
    public static function passwordRule(): Password
    {
        return Password::min(8)->mixedCase()->numbers()->symbols();
    }

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'password' => ['required', 'confirmed', self::passwordRule()],
        ], [
            'phone.regex' => 'Phone must be a valid 10-digit mobile number.',
        ]);

        $user = User::create($data + ['role' => User::ROLE_CUSTOMER]);
        AuditLog::record('auth.registered', $user, [], $user->id);

        return response()->json([
            'message' => 'Registration successful.',
            'user' => $user->toPublicArray(),
        ], 201);
    }

    /** Issues a Bearer token. Used by API clients and Playwright API tests. */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:60'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            AuditLog::record('auth.login_failed', null, ['email' => $data['email'], 'channel' => 'api'], $user?->id);

            return response()->json(['message' => 'Invalid email or password.', 'error_code' => 'INVALID_CREDENTIALS'], 401);
        }

        if ($user->status !== 'active') {
            return response()->json(['message' => 'Your account has been deactivated. Contact support.', 'error_code' => 'USER_INACTIVE'], 403);
        }

        $user->forceFill(['last_login_at' => now()])->save();
        $token = $user->createToken($data['device_name'] ?? 'api')->plainTextToken;
        AuditLog::record('auth.login', $user, ['channel' => 'api'], $user->id);

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $user->toPublicArray(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        } else {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['message' => 'Logged out successfully.']);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json(['user' => $user->toPublicArray() + [
            'daily_transfer_limit' => $user->dailyTransferLimit(),
        ]]);
    }
}
