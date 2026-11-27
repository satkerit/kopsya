<?php

declare(strict_types=1);

namespace App\Domain\Closing\Models;

use App\Domain\Closing\Enums\AccountingPeriodStatus;
use App\Domain\Security\Models\Branch;
use App\Models\User;
use Database\Factories\AccountingPeriodFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Per-branch book period. Exactly one row per (branch, business date); the
 * status gates whether postings are accepted for that date.
 *
 * @property AccountingPeriodStatus $status
 */
class AccountingPeriod extends Model
{
    /** @use HasFactory<AccountingPeriodFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'branch_id',
        'business_date',
        'status',
        'eod_completed_at',
        'eom_completed_at',
        'eoy_completed_at',
        'closed_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'business_date' => 'date',
            'status' => AccountingPeriodStatus::class,
            'eod_completed_at' => 'immutable_datetime',
            'eom_completed_at' => 'immutable_datetime',
            'eoy_completed_at' => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): AccountingPeriodFactory
    {
        return AccountingPeriodFactory::new();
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
    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
