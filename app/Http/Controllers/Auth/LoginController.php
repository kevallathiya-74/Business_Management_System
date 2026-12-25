<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = Str::lower(trim($credentials['email']));
        $throttleKey = $this->throttleKey($email, $request);

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => trans('auth.throttle', [
                    'seconds' => $seconds,
                    'minutes' => (int) ceil($seconds / 60),
                ]),
            ]);
        }

        $attempted = Auth::attempt([
            'email' => $email,
            'password' => $credentials['password'],
            'is_active' => true,
        ], $request->boolean('remember'));

        if (! $attempted) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        $this->initializeActiveBranch($request);

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('status', 'You have been signed out.');
    }

    public function switchBranch(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
        ]);

        $user = $request->user();
        $branch = Branch::where('id', $validated['branch_id'])
            ->where('is_active', true)
            ->firstOrFail();

        if ($user->role?->slug !== 'admin' && ! $user->branches()->where('branches.id', $branch->id)->exists()) {
            abort(403, 'You do not have access to this branch.');
        }

        $request->session()->put([
            'active_branch_id' => $branch->id,
            'active_branch_name' => $branch->name,
        ]);

        return back()->with('success', "Switched active branch to {$branch->name}.");
    }

    private function initializeActiveBranch(Request $request): void
    {
        $user = $request->user();
        if (! $user) {
            return;
        }

        $defaultBranch = $user->branches()
            ->where('branches.is_active', true)
            ->orderByDesc('user_branch_access.is_default')
            ->first();

        if (! $defaultBranch && $user->role?->slug === 'admin') {
            $defaultBranch = Branch::where('is_active', true)
                ->orderByDesc('is_head_office')
                ->first();
        }

        if ($defaultBranch) {
            $request->session()->put([
                'active_branch_id' => $defaultBranch->id,
                'active_branch_name' => $defaultBranch->name,
            ]);
        }
    }

    private function throttleKey(string $email, Request $request): string
    {
        return Str::transliterate(Str::lower($email)).'|'.$request->ip();
    }
}
