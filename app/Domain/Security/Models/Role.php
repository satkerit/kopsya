<?php

declare(strict_types=1);

namespace App\Domain\Security\Models;

use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A named bundle of permissions, scoped to a branch through user_branch_roles.
 *
 * @property string $max_approval_limit
 */
class Role extends Model
{
    /** @use HasFactory<RoleFactory> */
    use HasFactory;

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = ['code', 'name', 'max_approval_limit', 'is_system_locked'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'max_approval_limit' => 'decimal:2',
            'is_system_locked' => 'boolean',
        ];
    }

    protected static function newFactory(): RoleFactory
    {
        return RoleFactory::new();
    }

    /**
     * @return BelongsToMany<Permission, $this>
     */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permissions');
    }

    /**
     * @return HasMany<UserBranchRole, $this>
     */
    public function userBranchRoles(): HasMany
    {
        return $this->hasMany(UserBranchRole::class);
    }
}
