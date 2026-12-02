<?php

declare(strict_types=1);

namespace App\Domain\Saving\Models;

use App\Domain\Member\Models\Member;
use App\Domain\Saving\Enums\SavingAccountStatus;
use App\Domain\Security\Models\Branch;
use Database\Factories\SavingAccountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $branch_id
 * @property int $member_id
 * @property int $saving_product_id
 * @property string $account_number
 * @property string $balance
 * @property SavingAccountStatus $status
 * @property-read SavingProduct $product
 */
class SavingAccount extends Model
{
    /** @use HasFactory<SavingAccountFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'branch_id', 'member_id', 'saving_product_id', 'account_number',
        'balance', 'status', 'opened_at', 'term_months', 'maturity_date',
        'bilyet_number', 'aro_mode', 'opened_by', 'approval_status',
        'initial_deposit_amount', 'approved_by', 'approved_at', 'rejection_reason',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'balance' => 'decimal:2',
            'initial_deposit_amount' => 'decimal:2',
            'status' => SavingAccountStatus::class,
            'opened_at' => 'immutable_datetime',
            'term_months' => 'integer',
            'maturity_date' => 'date',
            'approved_at' => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): SavingAccountFactory
    {
        return SavingAccountFactory::new();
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

    /** @return BelongsTo<SavingProduct, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(SavingProduct::class, 'saving_product_id');
    }
}
