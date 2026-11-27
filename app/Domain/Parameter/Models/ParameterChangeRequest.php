<?php

declare(strict_types=1);

namespace App\Domain\Parameter\Models;

use App\Domain\Parameter\Enums\ParameterRequestStatus;
use App\Domain\Security\Models\Branch;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A pending, approved, or rejected parameter change. The row is the maker's
 * proposal; only an approval by a different user mutates the parameter itself
 * (docs/04 §1).
 *
 * @property ParameterRequestStatus $status
 * @property CarbonImmutable $requested_at
 * @property CarbonImmutable|null $approved_at
 */
class ParameterChangeRequest extends Model
{
    /** The table records its own request/approval timestamps. */
    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'parameter_id',
        'branch_id',
        'requested_value',
        'reason',
        'requested_by',
        'status',
        'approved_by',
        'approved_at',
        'rejection_reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ParameterRequestStatus::class,
            'requested_at' => 'immutable_datetime',
            'approved_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<SystemParameter, $this>
     */
    public function parameter(): BelongsTo
    {
        return $this->belongsTo(SystemParameter::class, 'parameter_id');
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
