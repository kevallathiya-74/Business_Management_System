<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    public function handle(Request $request, Closure $next, string $permissions): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            abort(403, 'Account is inactive or unauthenticated.');
        }

        if ($user->role?->slug === 'admin') {
            return $next($request);
        }

        foreach (explode('|', $permissions) as $permission) {
            if ($user->hasPermission(trim($permission))) {
                return $next($request);
            }
        }

        abort(403, 'You do not have permission to perform this action.');
    }
}
