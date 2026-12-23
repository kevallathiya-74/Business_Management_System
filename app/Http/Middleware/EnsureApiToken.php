<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $plainToken = $request->bearerToken();

        if (! is_string($plainToken) || $plainToken === '') {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $token = ApiToken::with('user.role')
            ->where('token_hash', hash('sha256', $plainToken))
            ->first();

        if (! $token || $token->isExpired()) {
            if ($token?->isExpired()) {
                $token->delete();
            }

            return response()->json(['message' => 'Invalid or expired API token.'], 401);
        }

        $user = $token->user;

        if (! $user || ! $user->is_active) {
            return response()->json(['message' => 'Account is inactive.'], 403);
        }

        if ($token->last_used_at === null || $token->last_used_at->lt(now()->subMinute())) {
            $token->forceFill(['last_used_at' => now()])->saveQuietly();
        }

        Auth::setUser($user);
        $request->setUserResolver(static fn () => $user);
        $request->attributes->set('api_token', $token);

        return $next($request);
    }
}
