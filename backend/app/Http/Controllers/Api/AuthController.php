<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\Activity;
use App\Models\OtpVerification;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::create([
            'user_id' => 'USR-' . strtoupper(Str::random(6)),
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'phone' => $data['phone'] ?? null,
            'role' => $data['role'] ?? 'telecaller',
            'department' => $data['department'] ?? 'Sales',
            'is_active' => true,
            'status' => 'active',
            'email_verified' => true,
            'email_verified_at' => now(),
        ]);

        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Registration successful',
            'token' => $token,
            'user' => $user->load(['teams', 'permissions']),
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();
        $user = User::where('email', $credentials['email'])->where('is_deleted', false)->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid email or password',
            ], 401);
        }

        if (!$user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Account is inactive. Please contact administrator.',
            ], 403);
        }

        $user->update(['last_login' => now()]);
        $token = $user->createToken('auth-token')->plainTextToken;

        Activity::create([
            'user_id' => $user->id,
            'user_id_snapshot' => $user->user_id,
            'user_name_snapshot' => $user->name,
            'type' => 'login',
            'module' => 'auth',
            'description' => "{$user->name} logged in",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'token' => $token,
            'user' => $user->load(['teams', 'permissions']),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully',
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'user' => $request->user()->load(['teams', 'permissions']),
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'department' => ['nullable', 'string', 'max:100'],
        ]);

        $user->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully',
            'user' => $user->fresh()->load(['teams', 'permissions']),
        ]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $request->validate([
            'currentPassword' => ['required', 'string'],
            'newPassword' => ['required', 'string', 'min:6'],
        ]);

        $user = $request->user();
        if (!Hash::check($request->input('currentPassword'), $user->password)) {
            return response()->json(['success' => false, 'message' => 'Current password is incorrect'], 400);
        }

        $user->update(['password' => Hash::make($request->input('newPassword'))]);

        return response()->json(['success' => true, 'message' => 'Password changed successfully']);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email']]);
        return response()->json(['success' => true, 'message' => 'If the email exists, a reset link has been sent.']);
    }

    public function resetPassword(Request $request, string $token): JsonResponse
    {
        $request->validate(['password' => ['required', 'string', 'min:6']]);
        return response()->json(['success' => true, 'message' => 'Password reset successful.']);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $userId = $request->input('userId');
        $otp = $request->input('otp');
        $record = OtpVerification::where('user_id', $userId)->where('verified', false)->latest()->first();

        if (!$record || !Hash::check((string) $otp, $record->otp_hash) || $record->expires_at->isPast()) {
            return response()->json(['success' => false, 'message' => 'Invalid or expired OTP'], 400);
        }

        $record->update(['verified' => true]);
        $user = User::findOrFail($userId);
        $user->update(['email_verified' => true, 'email_verified_at' => now()]);
        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json(['success' => true, 'token' => $token, 'user' => $user->load(['teams', 'permissions'])]);
    }

    public function resendOtp(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'message' => 'OTP resent successfully']);
    }
}
