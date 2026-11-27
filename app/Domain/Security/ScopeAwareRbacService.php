<?php

declare(strict_types=1);

namespace App\Domain\Security;

use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Resolves permissions for the (user, branch) pair and caches the result under
 * the `rbac:{userId}:{branchId}` tag so role/assignment changes can be
 * invalidated without flushing the whole store (AGENTS.md §3.C.1).
 */
final class ScopeAwareRbacService
{
    private const CACHE_TTL_SECONDS = 900;

    public function __construct(private readonly CacheManager $cache) {}

    public function allows(int $userId, int $branchId, string $permissionCode): bool
    {
        return in_array($permissionCode, $this->permissionsFor($userId, $branchId), true);
    }

    /**
     * @return list<string>
     */
    public function permissionsFor(int $userId, int $branchId): array
    {
        return $this->cache
            ->tags($this->tag($userId, $branchId))
            ->remember(
                $this->key($userId, $branchId),
                self::CACHE_TTL_SECONDS,
                fn (): array => $this->resolve($userId, $branchId),
            );
    }

    /**
     * Any active assignment — regardless of the permissions it grants — is what
     * allows a user to operate inside a branch.
     */
    public function hasBranchAccess(int $userId, int $branchId): bool
    {
        return DB::table('user_branch_roles')
            ->where('user_id', $userId)
            ->where('branch_id', $branchId)
            ->where('valid_from', '<=', now()->toDateString())
            ->where(fn (Builder $query) => $query
                ->whereNull('valid_until')
                ->orWhere('valid_until', '>=', now()->toDateString()))
            ->exists();
    }

    public function flush(int $userId, int $branchId): void
    {
        $this->cache->tags($this->tag($userId, $branchId))->flush();
    }

    /**
     * Branches the user may switch to right now, for the branch switcher UI.
     *
     * @return Collection<int, \stdClass>
     */
    public function branchesFor(int $userId): Collection
    {
        $today = now()->toDateString();

        return DB::table('user_branch_roles as ubr')
            ->join('branches as b', 'b.id', '=', 'ubr.branch_id')
            ->where('ubr.user_id', $userId)
            ->where('b.is_active', true)
            ->where('ubr.valid_from', '<=', $today)
            ->where(fn (Builder $query) => $query
                ->whereNull('ubr.valid_until')
                ->orWhere('ubr.valid_until', '>=', $today))
            ->distinct()
            ->orderBy('b.code')
            ->get(['b.id', 'b.code', 'b.name']);
    }

    /**
     * @return list<string>
     */
    private function resolve(int $userId, int $branchId): array
    {
        $today = now()->toDateString();

        $codes = DB::table('user_branch_roles as ubr')
            ->join('role_permissions as rp', 'rp.role_id', '=', 'ubr.role_id')
            ->join('permissions as p', 'p.id', '=', 'rp.permission_id')
            ->where('ubr.user_id', $userId)
            ->where('ubr.branch_id', $branchId)
            ->where('ubr.valid_from', '<=', $today)
            ->where(fn (Builder $query) => $query
                ->whereNull('ubr.valid_until')
                ->orWhere('ubr.valid_until', '>=', $today))
            ->distinct()
            ->pluck('p.code')
            ->all();

        return array_values(array_map(static fn (mixed $code): string => (string) $code, $codes));
    }

    /**
     * @return list<string>
     */
    private function tag(int $userId, int $branchId): array
    {
        return ["rbac:{$userId}:{$branchId}"];
    }

    private function key(int $userId, int $branchId): string
    {
        return "rbac.permissions:{$userId}:{$branchId}";
    }
}
