<?php

declare(strict_types=1);

namespace App\Domain\Parameter\Models;

use App\Domain\Security\Models\Branch;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\ParameterAuditLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only trail of every parameter change: who requested it, who
 * approved it, the previous and new value, and the origin address.
 *
 * @property CarbonImmutable $created_at
 */
class ParameterAuditLog extends Model
{
    /** @use HasFactory<ParameterAuditLogFactory> */
    use HasFactory;

    /** Audit rows are written once and never updated. */
    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'parameter_id',
        'branch_id',
        'old_value',
        'new_value',
        'reason',
        'changed_by',
        'approved_by',
        'ip_address',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): ParameterAuditLogFactory
    {
        return ParameterAuditLogFactory::new();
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
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
