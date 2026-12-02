<?php

declare(strict_types=1);

namespace App\Domain\Member\Models;

use App\Domain\Member\Enums\LegalEntityType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberLegalEntityProfile extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'member_id',
        'legal_entity_name',
        'legal_entity_type',
        'establishment_date',
        'establishment_deed_number',
        'legal_approval_number',
        'nib',
        'business_sector',
        'business_activity',
        'authorized_person_name',
        'authorized_person_nik',
        'authorized_person_nik_hash',
        'authorized_person_position',
        'authorized_person_phone',
        'beneficial_owner_name',
        'beneficial_owner_id',
        'beneficial_owner_id_hash',
        'beneficial_owner_relation',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'authorized_person_nik',
        'authorized_person_nik_hash',
        'authorized_person_phone',
        'beneficial_owner_id',
        'beneficial_owner_id_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'establishment_date' => 'date',
            'legal_entity_type' => LegalEntityType::class,
            'authorized_person_nik' => 'encrypted',
            'authorized_person_phone' => 'encrypted',
            'beneficial_owner_id' => 'encrypted',
        ];
    }

    /**
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }
}
