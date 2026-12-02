<?php

declare(strict_types=1);

namespace App\Domain\Member\Models;

use App\Domain\Member\Enums\IdentityType;
use App\Domain\Member\Enums\MemberApprovalStatus;
use App\Domain\Member\Enums\MemberStatus;
use App\Domain\Member\Enums\MemberType;
use App\Domain\Member\Enums\Religion;
use App\Domain\Security\Models\Branch;
use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $branch_id
 * @property string $cif
 * @property string $name
 * @property MemberStatus $status
 * @property MemberApprovalStatus $approval_status
 * @property MemberType $member_type
 * @property int $created_by
 * @property int|null $approved_by
 */
class Member extends Model
{
    /** @use HasFactory<MemberFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'branch_id',
        'member_type',
        'cif',
        'legacy_cif',
        'nik',
        'nik_hash',
        'identity_number',
        'identity_number_hash',
        'identity_type',
        'identity_expiry_date',
        'identity_lifetime',
        'nationality',
        'name',
        'email',
        'email_hash',
        'phone_primary',
        'phone_primary_hash',
        'address_legal',
        'city',
        'province',
        'postal_code',
        'address_domicile',
        'domicile_city',
        'domicile_province',
        'domicile_postal_code',
        'npwp',
        'npwp_hash',
        'religion',
        'is_pep',
        'pep_relation',
        'pep_position',
        'source_of_fund',
        'purpose_of_relationship',
        'income_range',
        'join_date',
        'status',
        'approval_status',
        'created_by',
        'submitted_by',
        'approved_by',
        'approved_at',
        'rejection_reason',
        'updated_by',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'nik',
        'nik_hash',
        'identity_number',
        'identity_number_hash',
        'email',
        'email_hash',
        'phone_primary',
        'phone_primary_hash',
        'address_legal',
        'address_domicile',
        'npwp',
        'npwp_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nik' => 'encrypted',
            'identity_number' => 'encrypted',
            'email' => 'encrypted',
            'phone_primary' => 'encrypted',
            'address_legal' => 'encrypted',
            'address_domicile' => 'encrypted',
            'npwp' => 'encrypted',
            'status' => MemberStatus::class,
            'approval_status' => MemberApprovalStatus::class,
            'member_type' => MemberType::class,
            'identity_type' => IdentityType::class,
            'religion' => Religion::class,
            'is_pep' => 'boolean',
            'identity_lifetime' => 'boolean',
            'identity_expiry_date' => 'date',
            'join_date' => 'date',
            'approved_at' => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): MemberFactory
    {
        return MemberFactory::new();
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return HasOne<MemberIndividualProfile, $this>
     */
    public function individualProfile(): HasOne
    {
        return $this->hasOne(MemberIndividualProfile::class);
    }

    /**
     * @return HasOne<MemberLegalEntityProfile, $this>
     */
    public function legalEntityProfile(): HasOne
    {
        return $this->hasOne(MemberLegalEntityProfile::class);
    }

    /**
     * @return HasMany<MemberDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(MemberDocument::class);
    }

    /**
     * @return HasMany<MemberChangeRequest, $this>
     */
    public function changeRequests(): HasMany
    {
        return $this->hasMany(MemberChangeRequest::class);
    }

    /**
     * @return HasMany<MemberAuditLog, $this>
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(MemberAuditLog::class);
    }
}
