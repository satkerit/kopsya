<?php

declare(strict_types=1);

namespace App\Domain\Security\Models;

use App\Domain\Security\ScopeAwareRbacService;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\UserBranchRoleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Binds a user to a role within one branch for a validity window. The
 * scope-aware RBAC check resolves (user, branch, permission) through this table.
 *
 * @property CarbonImmutable $valid_from
 * @property CarbonImmutable|null $valid_until
 */
class UserBranchRole extends Model
{
    /** @use HasFactory<UserBranchRoleFactory> */
    use HasFactory;

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = ['user_id', 'branch_id', 'role_id', 'is_default', 'valid_from', 'valid_until'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'valid_from' => 'date',
            'valid_until' => 'date',
        ];
    }

    protected static function newFactory(): UserBranchRoleFactory
    {
        return UserBranchRoleFactory::new();
    }

    /**
     * An assignment change must drop the cached permission set for that pair;
     * otherwise a revoked role keeps granting access until the TTL expires.
     */
    protected static function booted(): void
    {
        $flush = static function (self $assignment): void {
            app(ScopeAwareRbacService::class)->flush(
                (int) $assignment->user_id,
                (int) $assignment->branch_id,
            );
        };

        static::saved($flush);
        static::deleted($flush);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }
}
