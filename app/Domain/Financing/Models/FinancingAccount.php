<?php

declare(strict_types=1);

namespace App\Domain\Financing\Models;

use App\Domain\Financing\Enums\FinancingAkadType;
use App\Domain\Financing\Enums\FinancingStatus;
use App\Domain\Member\Models\Member;
use App\Domain\Security\Models\Branch;
use Database\Factories\FinancingAccountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $branch_id
 * @property int $member_id
 * @property int $financing_product_id
 * @property string $account_number
 * @property FinancingAkadType $akad_type
 * @property FinancingStatus $status
 * @property string $principal_amount
 * @property string $margin_amount
 * @property string $selling_price
 * @property string $outstanding_principal
 * @property string $outstanding_margin
 * @property int $tenor_months
 * @property int $created_by
 * @property int|null $approved_by
 */
class FinancingAccount extends Model
{
    /** @use HasFactory<FinancingAccountFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'branch_id', 'member_id', 'financing_product_id', 'account_number', 'akad_type', 'status',
        'principal_amount', 'margin_amount', 'selling_price', 'outstanding_principal', 'outstanding_margin',
        'tenor_months', 'created_by', 'approved_by', 'disbursed_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'akad_type' => FinancingAkadType::class,
            'status' => FinancingStatus::class,
            'principal_amount' => 'decimal:2',
            'margin_amount' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'outstanding_principal' => 'decimal:2',
            'outstanding_margin' => 'decimal:2',
            'disbursed_at' => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): FinancingAccountFactory
    {
        return FinancingAccountFactory::new();
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /** @return HasMany<FinancingSchedule, $this> */
    public function schedules(): HasMany
    {
        return $this->hasMany(FinancingSchedule::class);
    }
}
