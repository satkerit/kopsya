<?php

declare(strict_types=1);

namespace App\Domain\Member\Models;

use App\Domain\Member\Enums\Gender;
use App\Domain\Member\Enums\MaritalStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberIndividualProfile extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'member_id',
        'birth_place',
        'birth_date',
        'gender',
        'mother_maiden_name',
        'marital_status',
        'spouse_name',
        'occupation',
        'employer_name',
        'business_name',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = ['mother_maiden_name'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'gender' => Gender::class,
            'marital_status' => MaritalStatus::class,
            'mother_maiden_name' => 'encrypted',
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
