<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Domain\Security\Models\Role;
use App\Domain\Security\Models\UserBranchRole;
use App\Domain\Security\ScopeAwareRbacService;
use App\Http\Controllers\Controller;
use App\Http\Middleware\EnforceSessionIdleTimeout;
use App\Http\Middleware\EnsureActiveBranchSelected;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

final class DevLoginController extends Controller
{
    /**
     * Development-only shortcut: log in as a demo user for the given role.
     */
    public function __invoke(string $role, ScopeAwareRbacService $rbac): RedirectResponse
    {
        abort_if(app()->isProduction(), 404);

        $roleModel = Role::query()->where('code', $role)->firstOrFail();

        $branch = DB::table('branches')->where('is_active', true)->orderBy('id')->first();
        abort_if($branch === null, 404, 'Tidak ada cabang aktif untuk login development.');

        $email = sprintf('dev.%s@kopsya.test', mb_strtolower($roleModel->code));

        $user = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => sprintf('[DEV] %s', $roleModel->name),
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        UserBranchRole::query()->firstOrCreate(
            [
                'user_id' => $user->getKey(),
                'branch_id' => $branch->id,
                'role_id' => $roleModel->getKey(),
            ],
            [
                'is_default' => true,
                'valid_from' => now()->toDateString(),
                'valid_until' => null,
            ],
        );

        Auth::login($user, true);
        session()->regenerate();
        session()->put(EnforceSessionIdleTimeout::SESSION_KEY, now()->timestamp);

        $branches = $rbac->branchesFor((int) $user->getKey());
        if ($branches->isNotEmpty()) {
            session()->put(EnsureActiveBranchSelected::SESSION_KEY, (int) $branches->first()->id);
        } else {
            session()->put(EnsureActiveBranchSelected::SESSION_KEY, (int) $branch->id);
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
