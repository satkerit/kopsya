<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Financing\Models\FinancingAccount;
use App\Domain\Financing\Models\FinancingProduct;
use App\Domain\Member\Models\Member;
use App\Domain\Parameter\Models\SystemParameter;
use App\Domain\Saving\Models\SavingProduct;
use App\Domain\Security\Models\Branch;
use App\Domain\Security\Models\Role;
use App\Models\User;
use App\Policies\BranchPolicy;
use App\Policies\FinancingAccountPolicy;
use App\Policies\FinancingProductPolicy;
use App\Policies\MemberPolicy;
use App\Policies\ParameterPolicy;
use App\Policies\RolePolicy;
use App\Policies\SavingProductPolicy;
use App\Policies\UserPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(SystemParameter::class, ParameterPolicy::class);
        Gate::policy(Member::class, MemberPolicy::class);
        Gate::policy(SavingProduct::class, SavingProductPolicy::class);
        Gate::policy(FinancingProduct::class, FinancingProductPolicy::class);
        Gate::policy(FinancingAccount::class, FinancingAccountPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Branch::class, BranchPolicy::class);

        // Surface N+1 queries during development instead of hiding them behind lazy loads.
        Model::preventLazyLoading(! $this->app->isProduction());

        // Fail loudly on attributes that are neither fillable nor cast, instead of dropping them.
        Model::preventSilentlyDiscardingAttributes();

        // One bucket per (email, IP): blocks credential stuffing without letting
        // one office IP lock out every other account.
        RateLimiter::for('login', function (Request $request): Limit {
            $email = Str::transliterate(Str::lower((string) $request->input('email')));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });
    }
}
