<?php

declare(strict_types=1);

namespace App\Domain\Security\Models;

use App\Domain\Closing\Models\AccountingPeriod;
use App\Domain\Security\Enums\BranchType;
use Database\Factories\BranchFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A cooperative office: head office, branch, or sub-branch (kantor kas).
 *
 * @property BranchType $branch_type
 */
class Branch extends Model
{
    /** @use HasFactory<BranchFactory> */
    use HasFactory;

    /** The table only records a creation timestamp. */
    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = ['code', 'branch_numeric_code', 'parent_id', 'name', 'branch_type', 'is_active'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'branch_type' => BranchType::class,
            'is_active' => 'boolean',
            'created_at' => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): BranchFactory
    {
        return BranchFactory::new();
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<Branch, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * @return HasMany<AccountingPeriod, $this>
     */
    public function accountingPeriods(): HasMany
    {
        return $this->hasMany(AccountingPeriod::class);
    }
}
