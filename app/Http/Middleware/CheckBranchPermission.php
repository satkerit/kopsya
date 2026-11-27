<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Security\ScopeAwareRbacService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Verifies the (user, active branch, permission) triple before an action runs
 * (AGENTS.md §3.C.1). Usage: `->middleware('branch.permission:parameter.view')`.
 */
final class CheckBranchPermission
{
    public function __construct(private readonly ScopeAwareRbacService $rbac) {}

    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();
        $branchId = $request->session()->get(EnsureActiveBranchSelected::SESSION_KEY);

        abort_if($user === null || ! is_numeric($branchId), 403);

        abort_unless(
            $this->rbac->allows((int) $user->getKey(), (int) $branchId, $permission),
            403,
        );

        return $next($request);
    }
}
