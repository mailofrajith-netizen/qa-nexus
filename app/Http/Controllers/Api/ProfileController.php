<?php

namespace App\Http\Controllers\Api;

use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends ApiController
{
    public function show(Request $request): JsonResponse
    {
        return response()->json(['user' => $request->user()->toPublicArray()]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'phone' => ['required', 'regex:/^[6-9]\d{9}$/'],
        ], ['phone.regex' => 'Phone must be a valid 10-digit mobile number.']);

        $user = $request->user();
        $user->update($data);
        AuditLog::record('profile.updated', $user);

        return response()->json(['message' => 'Profile updated successfully.', 'user' => $user->toPublicArray()]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', AuthController::passwordRule()],
        ]);

        $user = $request->user();
        $user->update(['password' => $request->input('password')]);
        AuditLog::record('profile.password_changed', $user);

        return response()->json(['message' => 'Password changed successfully.']);
    }
}
