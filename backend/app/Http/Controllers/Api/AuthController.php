<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuditLogService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {
    }

    public function csrfCookie(): JsonResponse
    {
        return response()->json(['success' => true]);
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'university_id' => $validated['university_id'] ?? null,
            'user_type' => isset($validated['user_type'])
                ? UserType::from($validated['user_type'])
                : UserType::STUDENT,
            'role' => UserRole::USER,
            'is_active' => true,
            'password' => $validated['password'],
            'last_login_at' => now(),
        ]);

        Auth::guard('web')->login($user);

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        $this->auditLogService->log($user, 'auth.register', 'User', $user->id, [
            'email' => $user->email,
            'role' => $user->role->value,
        ]);

        return ApiResponse::success(
            new UserResource($user->fresh()),
            'Registrasi berhasil.',
            201
        );
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! $user->password || ! Hash::check($validated['password'], $user->password)) {
            return ApiResponse::error('Email atau password tidak valid.', 422);
        }

        if (! $user->is_active) {
            return ApiResponse::error('Akun Anda sedang dinonaktifkan. Silakan hubungi Admin.', 403);
        }

        Auth::guard('web')->login($user);

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        $user->update(['last_login_at' => now()]);

        $this->auditLogService->log($user, 'auth.login', 'User', $user->id, [
            'role' => $user->role->value,
        ]);

        return ApiResponse::success(
            new UserResource($user->fresh()),
            'Login berhasil.'
        );
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success(
            new UserResource($request->user()),
            'Authenticated user retrieved.'
        );
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user) {
            $this->auditLogService->log($user, 'auth.logout', 'User', $user->id);
        }

        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return ApiResponse::success(null, 'Logout berhasil.');
    }
}
