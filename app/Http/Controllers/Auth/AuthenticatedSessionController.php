<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Domain\Security\Models\Role;
use App\Domain\Security\ScopeAwareRbacService;
use App\Http\Controllers\Controller;
use App\Http\Middleware\EnforceSessionIdleTimeout;
use App\Http\Middleware\EnsureActiveBranchSelected;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        $devRoles = app()->isProduction()
            ? collect()
            : Role::query()->orderBy('name')->get(['code', 'name']);

        return view('auth.login', [
            'devRoles' => $devRoles,
        ]);
    }

    public function store(Request $request, ScopeAwareRbacService $rbac): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [], [
            'email' => 'alamat email',
            'password' => 'kata sandi',
        ]);

        $throttleKey = mb_strtolower((string) $request->input('email')).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        if (! Auth::attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'email' => 'Kredensial yang diberikan tidak cocok dengan data kami.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        $request->session()->regenerate();
        $request->session()->put(EnforceSessionIdleTimeout::SESSION_KEY, now()->timestamp);

        /** @var User $user */
        $user = Auth::user();
        $branches = $rbac->branchesFor((int) $user->getKey());

        if ($branches->isNotEmpty()) {
            $request->session()->put(EnsureActiveBranchSelected::SESSION_KEY, (int) $branches->first()->id);
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
