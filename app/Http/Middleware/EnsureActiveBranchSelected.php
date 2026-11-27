<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rejects requests that have not chosen a working branch, then publishes the
 * branch id to the log context so every downstream entry is branch-traceable.
 */
final class EnsureActiveBranchSelected
{
    public const SESSION_KEY = 'active_branch_id';

    public function handle(Request $request, Closure $next): Response
    {
        $branchId = $request->session()->get(self::SESSION_KEY);

        if (! is_numeric($branchId)) {
            abort(403, 'Cabang aktif belum dipilih.');
        }

        Context::add('branch_id', (int) $branchId);

        return $next($request);
    }
}
