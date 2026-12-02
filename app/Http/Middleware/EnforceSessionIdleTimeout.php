<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Parameter\ParameterService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ends a session that sat idle longer than `security.session_timeout_minutes`.
 */
final class EnforceSessionIdleTimeout
{
    public const SESSION_KEY = 'last_activity_at';

    public function __construct(private readonly ParameterService $parameters) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() === null) {
            return $next($request);
        }

        $lastActivity = $request->session()->get(self::SESSION_KEY);

        if (is_numeric($lastActivity)
            && now()->getTimestamp() - (int) $lastActivity >= $this->timeoutMinutes() * 60) {
            Auth::guard()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            abort(419, 'Sesi berakhir karena tidak ada aktivitas.');
        }

        $request->session()->put(self::SESSION_KEY, now()->getTimestamp());

        return $next($request);
    }

    private function timeoutMinutes(): int
    {
        try {
            $minutes = (int) $this->parameters->get('security.session_timeout_minutes', 15);
        } catch (\Throwable) {
            $minutes = 15;
        }

        return max(1, $minutes);
    }
}
