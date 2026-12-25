<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $email = Str::lower(trim($credentials['email']));
        $throttleKey = Str::transliterate($email).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return response()->json([
                'message' => trans('auth.throttle', [
                    'seconds' => $seconds,
                    'minutes' => (int) ceil($seconds / 60),
                ]),
                'retry_after' => $seconds,
            ], 429);
        }

        $user = User::with('role')
            ->where('email', $email)
            ->first();

        if (! $user || ! $user->is_active || ! Hash::check($credentials['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            return response()->json([
                'message' => trans('auth.failed'),
                'errors' => [
                    'email' => [trans('auth.failed')],
                ],
            ], 422);
        }

        RateLimiter::clear($throttleKey);

        $plainToken = bin2hex(random_bytes(32));
        $expiresAt = now()->addDays(7);

        ApiToken::create([
            'user_id' => $user->id,
            'name' => $credentials['device_name'] ?? 'api-client',
            'token_hash' => hash('sha256', $plainToken),
            'expires_at' => $expiresAt,
        ]);

        return response()->json([
            'token' => $plainToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt->toIso8601String(),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role ? [
                    'slug' => $user->role->slug,
                    'name' => $user->role->name,
                ] : null,
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->loadMissing('role.permissions');
        $isAdmin = $user->role?->slug === 'admin';

        $branches = $isAdmin
            ? Branch::where('is_active', true)->orderByDesc('is_head_office')->orderBy('name')->get(['id', 'name', 'code', 'is_head_office'])
            : $user->branches()->where('branches.is_active', true)->orderBy('name')->get(['branches.id', 'branches.name', 'branches.code', 'branches.is_head_office']);

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'is_active' => $user->is_active,
                'role' => $user->role ? [
                    'slug' => $user->role->slug,
                    'name' => $user->role->name,
                ] : null,
                'permissions' => $user->role?->permissions->pluck('slug')->values() ?? [],
                'branches' => $branches->map(fn (Branch $branch) => [
                    'id' => $branch->id,
                    'name' => $branch->name,
                    'code' => $branch->code,
                    'is_head_office' => (bool) $branch->is_head_office,
                ])->values(),
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->attributes->get('api_token');

        if ($token instanceof ApiToken) {
            $token->delete();
        }

        return response()->json(['message' => 'Signed out successfully.']);
    }

    public function logoutAll(Request $request): JsonResponse
    {
        $request->user()->apiTokens()->delete();

        return response()->json(['message' => 'All API sessions revoked.']);
    }
}
