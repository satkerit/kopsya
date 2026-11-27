<?php

declare(strict_types=1);

namespace App\Domain\Parameter\Models;

use App\Domain\Parameter\Enums\ParameterDataType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\SystemParameterFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A centrally managed business rule. No module may hard-code a business value;
 * it must be resolved through the parameter table (AGENTS.md §3.B.1).
 *
 * @property ParameterDataType $data_type
 * @property CarbonImmutable $updated_at
 */
class SystemParameter extends Model
{
    /** @use HasFactory<SystemParameterFactory> */
    use HasFactory;

    /** The table records only the last modification timestamp. */
    public const CREATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'group_id',
        'param_key',
        'label',
        'description',
        'data_type',
        'default_value',
        'current_value',
        'validation_rule',
        'is_branch_overridable',
        'requires_maker_checker',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data_type' => ParameterDataType::class,
            'is_branch_overridable' => 'boolean',
            'requires_maker_checker' => 'boolean',
            'updated_at' => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): SystemParameterFactory
    {
        return SystemParameterFactory::new();
    }

    /**
     * @return BelongsTo<ParameterGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(ParameterGroup::class, 'group_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * @return HasMany<BranchParameterOverride, $this>
     */
    public function branchOverrides(): HasMany
    {
        return $this->hasMany(BranchParameterOverride::class, 'parameter_id');
    }

    /**
     * @return HasMany<ParameterAuditLog, $this>
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(ParameterAuditLog::class, 'parameter_id');
    }
}
