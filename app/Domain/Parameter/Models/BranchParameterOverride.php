<?php

declare(strict_types=1);

namespace App\Domain\Parameter\Models;

use App\Domain\Security\Models\Branch;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\BranchParameterOverrideFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A branch-level value that wins over the system default. Only parameters
 * flagged as branch overridable may have a row here (docs/04).
 *
 * @property CarbonImmutable $updated_at
 */
class BranchParameterOverride extends Model
{
    /** @use HasFactory<BranchParameterOverrideFactory> */
    use HasFactory;

    /** The table records only the last modification timestamp. */
    public const CREATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = ['branch_id', 'parameter_id', 'override_value', 'approved_by'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'updated_at' => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): BranchParameterOverrideFactory
    {
        return BranchParameterOverrideFactory::new();
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsTo<SystemParameter, $this>
     */
    public function parameter(): BelongsTo
    {
        return $this->belongsTo(SystemParameter::class, 'parameter_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
